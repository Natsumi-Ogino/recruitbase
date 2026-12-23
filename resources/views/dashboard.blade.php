@extends('layouts.app')

@section('title', 'ダッシュボード')

@section('content')
    <header class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm font-bold tracking-[0.16em] text-[#0F766E]">RECRUITING OVERVIEW</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">ダッシュボード</h1>
            <p class="mt-2 text-slate-600">採用状況と対応が必要な応募者を確認できます。</p>
        </div>
        <a href="{{ route('applicants.create') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-[#0F766E] px-5 font-semibold text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-[#0B5F59] hover:shadow-md focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">
            <span aria-hidden="true" class="text-xl leading-none">＋</span>
            応募者を登録
        </a>
    </header>

    <section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="主要な採用状況">
        @foreach ([
            ['label' => '総応募者数', 'count' => $summary['total'], 'accent' => 'bg-[#0F766E]', 'number' => 'text-[#0F766E]', 'surface' => 'bg-[#F2FAF9]'],
            ['label' => '書類選考中', 'count' => $summary['documentScreening'], 'accent' => 'bg-slate-500', 'number' => 'text-slate-700', 'surface' => 'bg-slate-50'],
            ['label' => '面接予定', 'count' => $summary['upcomingInterviews'], 'accent' => 'bg-blue-600', 'number' => 'text-blue-700', 'surface' => 'bg-blue-50'],
            ['label' => '内定', 'count' => $summary['offered'], 'accent' => 'bg-emerald-500', 'number' => 'text-emerald-700', 'surface' => 'bg-emerald-50'],
        ] as $metric)
            <div class="relative overflow-hidden rounded-xl border border-[#DCE4E8] bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <span class="absolute inset-x-0 top-0 h-1 {{ $metric['accent'] }}" aria-hidden="true"></span>
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="font-semibold text-slate-600">{{ $metric['label'] }}</p>
                        <p class="mt-3 text-4xl font-bold tracking-tight {{ $metric['number'] }}"><span>{{ $metric['count'] }}</span><span class="ml-1 text-base font-semibold text-slate-600">人</span></p>
                    </div>
                    <span class="flex h-10 w-10 items-center justify-center rounded-full {{ $metric['surface'] }}" aria-hidden="true"><span class="h-2.5 w-2.5 rounded-full {{ $metric['accent'] }}"></span></span>
                </div>
            </div>
        @endforeach
    </section>

    <section @class(['mt-6 rounded-xl border p-5 shadow-sm', 'border-amber-300 bg-amber-50' => $overdueCount > 0, 'border-[#DCE4E8] bg-white' => $overdueCount === 0]) aria-labelledby="overdue-heading">
        <div class="flex flex-wrap items-center justify-between gap-3"><h2 id="overdue-heading" class="border-l-4 border-amber-500 pl-3 text-xl font-bold">{{ $overdueCount > 0 ? '⚠ ' : '' }}更新が必要な応募者 <span class="text-base">{{ $overdueCount }}人</span></h2><a href="{{ route('applicants.index', ['status' => 'interview_scheduled', 'sort' => 'interview_date_asc']) }}" class="font-semibold text-[#0F5F68] hover:underline">更新が必要な応募者をすべて見る</a></div>
        @if ($overdueApplicants->isEmpty())
            <p class="mt-3 text-slate-700">現在、更新が必要な応募者はいません。</p>
        @else
            <p class="mt-2 text-sm text-slate-700">面接予定日を過ぎた応募者の選考状況を確認してください。</p>
            <ul class="mt-4 divide-y divide-amber-200">@foreach ($overdueApplicants as $applicant)<li class="grid gap-1 py-3 sm:grid-cols-[7rem_1fr_1fr_auto] sm:items-center"><span>{{ $applicant->interview_date->format('n月j日') }}</span><a href="{{ route('applicants.show', $applicant) }}" class="font-semibold text-blue-700 hover:underline">{{ $applicant->name }}</a><span>{{ $applicant->jobPosition->name }}</span><a href="{{ route('applicants.show', $applicant) }}" class="text-sm font-semibold text-blue-700 hover:underline">応募者詳細</a></li>@endforeach</ul>
        @endif
    </section>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <section class="rounded-xl border border-[#DCE4E8] bg-white p-5 shadow-sm" aria-labelledby="upcoming-heading">
            <div class="flex flex-wrap items-center justify-between gap-3"><h2 id="upcoming-heading" class="border-l-4 border-blue-600 pl-3 text-xl font-bold">直近の面接予定</h2><a href="{{ route('applicants.index', ['status' => 'interview_scheduled', 'sort' => 'interview_date_asc']) }}" class="font-semibold text-[#0F5F68] hover:underline">面接予定をすべて見る</a></div>
            @if ($upcomingInterviews->isEmpty())<p class="mt-4 text-slate-700">今後の面接予定はありません。</p>@else<ul class="mt-4 divide-y divide-[#DCE4E8]">@foreach ($upcomingInterviews as $applicant)<li class="grid gap-1 py-3 sm:grid-cols-[7rem_1fr_1fr] sm:items-center"><span>{{ $applicant->interview_date->format('n月j日') }}</span><a href="{{ route('applicants.show', $applicant) }}" class="font-semibold text-blue-700 hover:underline">{{ $applicant->name }}</a><span>{{ $applicant->jobPosition->name }}</span></li>@endforeach</ul>@endif
        </section>

        <section class="rounded-xl border border-[#DCE4E8] bg-white p-5 shadow-sm" aria-labelledby="statuses-heading">
            <h2 id="statuses-heading" class="border-l-4 border-[#0F766E] pl-3 text-xl font-bold">選考ステータス</h2>
            <dl class="mt-4 grid gap-3 sm:grid-cols-2">@foreach ($statuses as $status)<div class="flex items-center justify-between gap-3 rounded-lg bg-slate-50 p-3"><dt><x-status-badge :status="$status" /></dt><dd class="font-bold">{{ $status->applicants_count }}人</dd></div>@endforeach</dl>
        </section>
    </div>

    <section class="mt-6 rounded-xl border border-[#DCE4E8] bg-white p-5 shadow-sm" aria-labelledby="monthly-heading">
        <h2 id="monthly-heading" class="border-l-4 border-[#0F766E] pl-3 text-xl font-bold">月別応募者数</h2>
        <p class="mt-2 text-sm text-slate-600">当月を含む直近12か月の応募者数です。</p>
        <noscript><p class="mt-3 text-sm text-slate-600">グラフはJavaScriptが有効な場合に表示されます。月別の件数は次の表で確認できます。</p></noscript>
        <div class="mt-5 h-64 sm:h-72" data-monthly-chart-container hidden><canvas data-monthly-chart data-labels="{{ $monthlyApplications->pluck('label')->toJson() }}" data-counts="{{ $monthlyApplications->pluck('count')->toJson() }}" aria-label="直近12か月の月別応募者数の棒グラフ" role="img"></canvas></div>
        <h3 class="mt-8 font-bold">月別応募者数の一覧</h3>
        <div class="mt-3 overflow-x-auto" tabindex="0" aria-label="月別応募者数表。横にスクロールできます">
            <table class="w-full min-w-[720px] text-center text-sm"><thead><tr class="border-b border-[#DCE4E8] bg-slate-50">@foreach ($monthlyApplications as $month)<th class="whitespace-nowrap px-3 py-3">{{ $month['label'] }}</th>@endforeach</tr></thead><tbody><tr>@foreach ($monthlyApplications as $month)<td class="border-b border-[#DCE4E8] px-3 py-3">{{ $month['count'] }}件</td>@endforeach</tr></tbody></table>
        </div>
    </section>
@endsection
