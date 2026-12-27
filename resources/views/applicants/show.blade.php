@extends('layouts.app')

@section('title', $applicant->name)

@section('content')
    @if (session('success'))
        <div class="mb-6 rounded-xl border border-emerald-300 bg-emerald-50 p-4 text-emerald-900" role="status">
            <p class="font-bold">{{ session('success') }}</p>
        </div>
    @endif
    <a href="{{ route('applicants.index', $indexParameters) }}" class="font-semibold text-blue-700 hover:underline">応募者一覧へ戻る</a>
    <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-3xl font-bold">{{ $applicant->name }}</h1>
        <a href="{{ route('applicants.edit', ['applicant' => $applicant, ...$indexParameters]) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-400 bg-white px-5 font-semibold hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">応募者情報を編集</a>
    </div>
    <dl class="mt-6 grid gap-px overflow-hidden rounded-xl border border-[#DCE4E8] bg-[#DCE4E8] sm:grid-cols-2">
        @foreach (['フリガナ' => $applicant->name_kana, 'メールアドレス' => $applicant->email, '電話番号' => $applicant->phone ?: '未登録', '大学・学校名' => $applicant->university ?: '未登録', '学部・学科' => $applicant->faculty ?: '未登録', '応募職種' => $applicant->jobPosition->name, '応募日' => $applicant->application_date->format('Y年n月j日'), '選考ステータス' => $applicant->status->name, '面接予定日' => $applicant->interview_date?->format('Y年n月j日') ?? '未登録', 'メモ' => $applicant->notes ?: '未登録'] as $label => $value)
            <div class="bg-white p-5"><dt class="text-sm font-semibold text-slate-600">{{ $label }}</dt><dd class="mt-2 whitespace-pre-wrap break-words">{{ $value }}</dd></div>
        @endforeach
    </dl>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="rounded-xl border border-[#DCE4E8] bg-white p-5 shadow-sm" aria-labelledby="selection-heading">
            <h2 id="selection-heading" class="text-xl font-bold">選考情報を更新</h2>
            <p class="mt-2 text-sm text-slate-600">入力内容は「更新する」を押すと保存されます。</p>
            @if ($applicant->status->code === 'interview_scheduled' && $applicant->interview_date?->isBefore(today()))
                <div class="mt-4 rounded-lg border border-amber-300 bg-amber-50 p-4 text-amber-950" role="alert">
                    <p class="font-bold">選考状況の更新が必要です</p>
                    <p class="mt-1 text-sm">面接予定日を過ぎています。面接結果に合わせて選考ステータスを更新してください。</p>
                </div>
            @endif
            @if ($errors->any())
                <div class="mt-4 rounded-lg border border-red-300 bg-red-50 p-4 text-red-900" role="alert">
                    <p class="font-bold">選考情報を確認してください。</p>
                </div>
            @endif
            <form method="POST" action="{{ route('applicants.selection.update', $applicant) }}" class="mt-4" data-applicant-form novalidate>
                @csrf
                @method('PATCH')
                <input type="hidden" name="lock_version" value="{{ $applicant->lock_version }}">
                @foreach ($indexParameters as $key => $value)<input type="hidden" name="_index_{{ $key === 'job_position' ? 'job_position' : $key }}" value="{{ $value }}">@endforeach
                <label for="status_id" class="block font-semibold">選考ステータス <span class="text-red-700">必須</span></label>
                <select id="status_id" name="status_id" class="mt-2 min-h-11 w-full rounded-lg border border-slate-500 bg-white px-3" data-status-select>
                    @foreach ($statuses as $status)<option value="{{ $status->id }}" @selected((string) old('status_id', $applicant->status_id) === (string) $status->id)>{{ $status->name }}</option>@endforeach
                </select>
                @error('status_id')<p class="mt-2 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
                <div class="mt-4" data-interview-field data-interview-scheduled-id="{{ $interviewScheduledStatusId }}">
                    <label for="interview_date" class="block font-semibold">面接予定日 <span class="text-sm font-normal text-slate-600" data-interview-requirement>任意</span></label>
                    <input id="interview_date" name="interview_date" type="date" value="{{ old('interview_date', $applicant->interview_date?->toDateString()) }}" class="mt-2 min-h-11 w-full rounded-lg border border-slate-500 px-3">
                    <p class="mt-2 text-sm text-slate-600">「面接予定」の場合は本日以降の日付が必須です。</p>
                    @error('interview_date')<p class="mt-1 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="mt-5 min-h-11 w-full rounded-lg bg-[#0F766E] px-5 font-semibold text-white hover:bg-[#0B5F59]" data-submit-button>更新する</button>
            </form>
        </section>
        <section class="rounded-xl border border-[#DCE4E8] bg-white p-5 shadow-sm" aria-labelledby="system-heading">
            <h2 id="system-heading" class="text-xl font-bold">システム情報</h2>
            <dl class="mt-4 space-y-4"><div><dt class="text-sm font-semibold text-slate-600">登録日時</dt><dd class="mt-1">{{ $applicant->created_at->timezone(config('app.timezone'))->format('Y年n月j日 H:i') }}</dd></div><div><dt class="text-sm font-semibold text-slate-600">更新日時</dt><dd class="mt-1">{{ $applicant->updated_at->timezone(config('app.timezone'))->format('Y年n月j日 H:i') }}</dd></div></dl>
        </section>
    </div>

    <section class="mt-8 rounded-xl border border-red-300 bg-white p-5" aria-labelledby="delete-heading">
        <h2 id="delete-heading" class="text-xl font-bold">応募者の削除</h2>
        <p class="mt-2 text-slate-700">削除すると通常画面から確認できなくなります。</p>
        <a href="{{ route('applicants.delete', ['applicant' => $applicant, ...$indexParameters]) }}" class="mt-4 inline-flex min-h-11 items-center rounded-lg border border-red-700 px-5 font-semibold text-red-700 hover:bg-red-50" data-delete-open>削除する</a>
    </section>
    <dialog class="m-auto max-h-[calc(100vh-2rem)] w-[calc(100%-2rem)] max-w-lg overflow-y-auto rounded-xl p-0 backdrop:bg-slate-900/60" data-delete-dialog aria-labelledby="delete-dialog-heading">
        <div class="p-6">
            <h2 id="delete-dialog-heading" class="text-xl font-bold">応募者を削除しますか？</h2>
            <p class="mt-4">「{{ $applicant->name }}」を削除します。</p>
            <p class="mt-2 text-sm text-slate-700">削除後は画面から元に戻せません。デモデータは管理者が必要に応じて初期化します。</p>
            <form method="POST" action="{{ route('applicants.destroy', $applicant) }}" class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                @csrf
                @method('DELETE')
                <input type="hidden" name="lock_version" value="{{ $applicant->lock_version }}">
                @foreach ($indexParameters as $key => $value)<input type="hidden" name="_index_{{ $key === 'job_position' ? 'job_position' : $key }}" value="{{ $value }}">@endforeach
                <button type="button" class="min-h-11 rounded-lg border border-slate-400 px-5 font-semibold" data-delete-cancel>キャンセル</button>
                <button type="submit" class="min-h-11 rounded-lg bg-red-700 px-5 font-semibold text-white hover:bg-red-800">削除する</button>
            </form>
        </div>
    </dialog>
@endsection
