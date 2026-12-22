@extends('layouts.app')

@section('title', '応募者一覧')

@section('content')
    @if (session('success'))
        <div class="mb-6 rounded-xl border border-emerald-300 bg-emerald-50 p-4 text-emerald-900" role="status"><p class="font-bold">{{ session('success') }}</p></div>
    @endif
    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div><h1 class="text-3xl font-bold">応募者一覧</h1><p class="mt-2 text-slate-600">登録済みの応募者を検索・確認できます。</p></div>
        <a href="{{ route('applicants.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-[#0F766E] px-4 font-semibold text-white hover:bg-[#0B5F59] focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">応募者を登録</a>
    </header>

    @if ($errors->any())
        <div class="mt-6 rounded-xl border border-amber-300 bg-amber-50 p-4 text-amber-900" role="alert">
            <p class="font-bold">検索条件を確認してください。</p>
        </div>
    @endif

    <form method="GET" action="{{ route('applicants.index') }}" class="mt-6 rounded-xl border border-[#DCE4E8] bg-white p-4 shadow-sm sm:p-6">
        <div>
            <label for="name" class="block font-semibold">氏名</label>
            <input id="name" name="name" type="search" value="{{ $filters['name'] }}" maxlength="100" placeholder="氏名を入力" class="mt-2 min-h-11 w-full rounded-lg border border-slate-500 px-3 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">
        </div>
        <div class="mt-6 grid gap-4 md:grid-cols-3">
            <div><label for="job_position" class="block font-semibold">応募職種</label><select id="job_position" name="job_position" class="mt-2 min-h-11 w-full rounded-lg border border-slate-500 px-3"> <option value="">すべての職種</option>@foreach ($jobPositions as $item)<option value="{{ $item->code }}" @selected($filters['job_position'] === $item->code)>{{ $item->name }}</option>@endforeach</select></div>
            <div><label for="status" class="block font-semibold">選考ステータス</label><select id="status" name="status" class="mt-2 min-h-11 w-full rounded-lg border border-slate-500 px-3"><option value="">すべてのステータス</option>@foreach ($statuses as $item)<option value="{{ $item->code }}" @selected($filters['status'] === $item->code)>{{ $item->name }}</option>@endforeach</select></div>
            <div>
                <label for="sort" class="block font-semibold">並び替え</label>
                <select id="sort" name="sort" class="mt-2 min-h-11 w-full rounded-lg border border-slate-500 px-3" aria-describedby="sort-priority-description" data-sort-select>
                    <option value="application_date_desc">応募日が新しい順</option>
                    <option value="interview_date_asc" @selected($filters['sort'] === 'interview_date_asc')>面接対応の優先順</option>
                </select>
                <p id="sort-priority-description" class="mt-2 text-sm text-slate-600" data-sort-description @hidden($filters['sort'] !== 'interview_date_asc')>期限を過ぎた面接予定、今後の面接予定、その他の日付登録済み、未登録の順に表示します。</p>
            </div>
        </div>
        <div class="mt-6 flex flex-wrap justify-end gap-3">
            <a href="{{ route('applicants.index') }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-400 px-4 font-semibold hover:bg-slate-50">条件をクリア</a>
            <button type="submit" class="min-h-11 rounded-lg bg-[#0F766E] px-6 font-semibold text-white hover:bg-[#0B5F59] focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">検索</button>
        </div>
    </form>

    <section class="mt-6" aria-labelledby="result-heading">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <h2 id="result-heading" class="text-xl font-bold">検索結果 {{ $applicants->total() }}件</h2>
            @if ($applicants->count())<p class="text-sm text-slate-600">{{ $applicants->firstItem() }}〜{{ $applicants->lastItem() }}件を表示</p>@endif
        </div>
        @if ($applicants->isEmpty())
            <div class="mt-4 rounded-xl border border-[#DCE4E8] bg-white p-8 text-center"><p class="font-bold">{{ array_filter([$filters['name'], $filters['job_position'], $filters['status']]) ? '条件に一致する応募者が見つかりませんでした。' : '応募者がまだ登録されていません。' }}</p></div>
        @else
            <p class="mt-4 text-sm text-slate-600 md:hidden">表を横にスクロールできます。</p>
            <div class="mt-4 overflow-x-auto rounded-xl border border-[#DCE4E8] bg-white shadow-sm" tabindex="0" aria-label="応募者一覧表。横にスクロールできます">
                <table class="w-full min-w-[960px] text-left text-sm">
                    <thead class="bg-slate-50"><tr class="h-11 border-b border-[#DCE4E8]"><th class="px-3">氏名</th><th class="px-3">大学・学校名</th><th class="px-3">応募職種</th><th class="px-3">応募日</th><th class="px-3">選考ステータス</th><th class="px-3">面接予定日</th></tr></thead>
                    <tbody>@foreach ($applicants as $applicant)<tr class="min-h-13 border-b border-[#DCE4E8] last:border-0 hover:bg-[#F1F7F6]"><td class="px-3 py-4"><a class="font-semibold text-blue-700 hover:underline" href="{{ route('applicants.show', ['applicant' => $applicant, ...$indexParameters, ...($applicants->currentPage() > 1 ? ['page' => $applicants->currentPage()] : [])]) }}">{{ $applicant->name }}</a></td><td class="px-3 py-4">{{ $applicant->university ?: '未登録' }}</td><td class="px-3 py-4">{{ $applicant->jobPosition->name }}</td><td class="whitespace-nowrap px-3 py-4">{{ $applicant->application_date->format('Y年n月j日') }}</td><td class="px-3 py-4"><x-status-badge :status="$applicant->status" /></td><td class="whitespace-nowrap px-3 py-4">{{ $applicant->interview_date?->format('Y年n月j日') ?? '未登録' }}</td></tr>@endforeach</tbody>
                </table>
            </div>
            @if ($applicants->hasPages())<div class="mt-6">{{ $applicants->onEachSide(1)->links('vendor.pagination.recruitbase') }}</div>@endif
        @endif
    </section>
@endsection
