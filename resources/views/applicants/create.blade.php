@extends('layouts.app')

@php($isEditing = isset($applicant))

@section('title', $isEditing ? '応募者情報を編集' : '応募者を登録')

@section('content')
    <header>
        @if ($isEditing)
            <a href="{{ route('applicants.show', ['applicant' => $applicant, ...$indexParameters]) }}" class="font-semibold text-blue-700 hover:underline">{{ $applicant->name }}の詳細へ戻る</a>
        @endif
        <h1 @class(['text-3xl font-bold', 'mt-4' => $isEditing])>{{ $isEditing ? '応募者情報を編集' : '応募者を登録' }}</h1>
        <p class="mt-2 text-slate-600">{{ $isEditing ? '登録済みの情報を修正します。' : '応募者の基本情報と現在の選考状況を入力してください。' }}</p>
        <p class="mt-2 text-sm"><span class="font-bold text-red-700">必須</span>の項目は入力が必要です。</p>
    </header>

    <aside class="mt-6 rounded-xl border border-amber-300 bg-amber-50 p-4 text-amber-950" aria-labelledby="privacy-heading">
        <h2 id="privacy-heading" class="font-bold">デモ利用時のお願い</h2>
        <p class="mt-1 text-sm">このアプリはポートフォリオ用のデモです。実在する人物の個人情報は入力しないでください。</p>
    </aside>

    @if ($errors->any())
        <div class="mt-6 rounded-xl border border-red-300 bg-red-50 p-4 text-red-900" role="alert" aria-labelledby="error-summary-heading" tabindex="-1">
            <h2 id="error-summary-heading" class="font-bold">入力内容に{{ $errors->count() }}件のエラーがあります。</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">
                @foreach ($errors->messages() as $field => $messages)
                    @foreach ($messages as $message)
                        <li><a href="#{{ $field }}" class="underline">{{ $message }}</a></li>
                    @endforeach
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $isEditing ? route('applicants.update', $applicant) : route('applicants.store') }}" class="mt-6 rounded-xl border border-[#DCE4E8] bg-white p-4 shadow-sm sm:p-6" data-applicant-form novalidate>
        @csrf
        @if ($isEditing)
            @method('PATCH')
            <input type="hidden" name="lock_version" value="{{ $applicant->lock_version }}">
            <input type="hidden" name="_index_name" value="{{ $indexParameters['name'] ?? '' }}">
            <input type="hidden" name="_index_job_position" value="{{ $indexParameters['job_position'] ?? '' }}">
            <input type="hidden" name="_index_status" value="{{ $indexParameters['status'] ?? '' }}">
            <input type="hidden" name="_index_sort" value="{{ $indexParameters['sort'] ?? '' }}">
            <input type="hidden" name="_index_page" value="{{ $indexParameters['page'] ?? '' }}">
        @endif

        <div class="grid gap-6 lg:grid-cols-2">
            <div>
                <label for="name" class="block font-semibold">氏名 <span class="text-sm text-red-700">必須</span></label>
                <input id="name" name="name" type="text" value="{{ old('name', $applicant->name ?? '') }}" maxlength="100" autocomplete="name" required @class(['mt-2 min-h-11 w-full rounded-lg border px-3 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2', 'border-red-600' => $errors->has('name'), 'border-slate-500' => ! $errors->has('name')]) @if ($errors->has('name')) aria-invalid="true" aria-describedby="name-error" @endif>
                @error('name')<p id="name-error" class="mt-2 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="name_kana" class="block font-semibold">フリガナ <span class="text-sm text-red-700">必須</span></label>
                <input id="name_kana" name="name_kana" type="text" value="{{ old('name_kana', $applicant->name_kana ?? '') }}" maxlength="100" required @class(['mt-2 min-h-11 w-full rounded-lg border px-3 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2', 'border-red-600' => $errors->has('name_kana'), 'border-slate-500' => ! $errors->has('name_kana')]) aria-describedby="name-kana-help{{ $errors->has('name_kana') ? ' name-kana-error' : '' }}" @if ($errors->has('name_kana')) aria-invalid="true" @endif>
                <p id="name-kana-help" class="mt-2 text-sm text-slate-600">全角カタカナで入力してください。</p>
                @error('name_kana')<p id="name-kana-error" class="mt-1 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="email" class="block font-semibold">メールアドレス <span class="text-sm text-red-700">必須</span></label>
                <input id="email" name="email" type="email" value="{{ old('email', $applicant->email ?? '') }}" maxlength="254" autocomplete="email" required @class(['mt-2 min-h-11 w-full rounded-lg border px-3 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2', 'border-red-600' => $errors->has('email'), 'border-slate-500' => ! $errors->has('email')]) @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
                @error('email')<p id="email-error" class="mt-2 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="phone" class="block font-semibold">電話番号 <span class="text-sm font-normal text-slate-600">任意</span></label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone', $applicant->phone ?? '') }}" maxlength="30" autocomplete="tel" @class(['mt-2 min-h-11 w-full rounded-lg border px-3 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2', 'border-red-600' => $errors->has('phone'), 'border-slate-500' => ! $errors->has('phone')]) aria-describedby="phone-help{{ $errors->has('phone') ? ' phone-error' : '' }}" @if ($errors->has('phone')) aria-invalid="true" @endif>
                <p id="phone-help" class="mt-2 text-sm text-slate-600">国内番号、または+から始まる国際番号を入力できます。</p>
                @error('phone')<p id="phone-error" class="mt-1 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="university" class="block font-semibold">大学・学校名 <span class="text-sm font-normal text-slate-600">任意</span></label>
                <input id="university" name="university" type="text" value="{{ old('university', $applicant->university ?? '') }}" maxlength="150" @class(['mt-2 min-h-11 w-full rounded-lg border px-3 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2', 'border-red-600' => $errors->has('university'), 'border-slate-500' => ! $errors->has('university')]) @if ($errors->has('university')) aria-invalid="true" aria-describedby="university-error" @endif>
                @error('university')<p id="university-error" class="mt-2 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="faculty" class="block font-semibold">学部・学科 <span class="text-sm font-normal text-slate-600">任意</span></label>
                <input id="faculty" name="faculty" type="text" value="{{ old('faculty', $applicant->faculty ?? '') }}" maxlength="150" @class(['mt-2 min-h-11 w-full rounded-lg border px-3 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2', 'border-red-600' => $errors->has('faculty'), 'border-slate-500' => ! $errors->has('faculty')]) @if ($errors->has('faculty')) aria-invalid="true" aria-describedby="faculty-error" @endif>
                @error('faculty')<p id="faculty-error" class="mt-2 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="job_position_id" class="block font-semibold">応募職種 <span class="text-sm text-red-700">必須</span></label>
                <select id="job_position_id" name="job_position_id" required @class(['mt-2 min-h-11 w-full rounded-lg border bg-white px-3 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2', 'border-red-600' => $errors->has('job_position_id'), 'border-slate-500' => ! $errors->has('job_position_id')]) @if ($errors->has('job_position_id')) aria-invalid="true" aria-describedby="job-position-error" @endif>
                    <option value="">選択してください</option>
                    @foreach ($jobPositions as $jobPosition)<option value="{{ $jobPosition->id }}" @selected((string) old('job_position_id', $applicant->job_position_id ?? '') === (string) $jobPosition->id)>{{ $jobPosition->name }}</option>@endforeach
                </select>
                @error('job_position_id')<p id="job-position-error" class="mt-2 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="application_date" class="block font-semibold">応募日 <span class="text-sm text-red-700">必須</span></label>
                <input id="application_date" name="application_date" type="date" value="{{ old('application_date', isset($applicant) ? $applicant->application_date->toDateString() : '') }}" max="{{ today()->toDateString() }}" required @class(['mt-2 min-h-11 w-full rounded-lg border px-3 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2', 'border-red-600' => $errors->has('application_date'), 'border-slate-500' => ! $errors->has('application_date')]) @if ($errors->has('application_date')) aria-invalid="true" aria-describedby="application-date-error" @endif>
                @error('application_date')<p id="application-date-error" class="mt-2 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="status_id" class="block font-semibold">選考ステータス <span class="text-sm text-red-700">必須</span></label>
                <select id="status_id" name="status_id" required data-status-select @class(['mt-2 min-h-11 w-full rounded-lg border bg-white px-3 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2', 'border-red-600' => $errors->has('status_id'), 'border-slate-500' => ! $errors->has('status_id')]) @if ($errors->has('status_id')) aria-invalid="true" aria-describedby="status-error" @endif>
                    <option value="">選択してください</option>
                    @foreach ($statuses as $status)<option value="{{ $status->id }}" @selected((string) old('status_id', $applicant->status_id ?? '') === (string) $status->id)>{{ $status->name }}</option>@endforeach
                </select>
                @error('status_id')<p id="status-error" class="mt-2 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
            </div>

            <div data-interview-field data-interview-scheduled-id="{{ $interviewScheduledStatusId }}">
                <label for="interview_date" class="block font-semibold">面接予定日 <span class="text-sm font-normal text-slate-600" data-interview-requirement>任意</span></label>
                <input id="interview_date" name="interview_date" type="date" value="{{ old('interview_date', isset($applicant) ? $applicant->interview_date?->toDateString() : '') }}" @class(['mt-2 min-h-11 w-full rounded-lg border px-3 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2', 'border-red-600' => $errors->has('interview_date'), 'border-slate-500' => ! $errors->has('interview_date')]) aria-describedby="interview-date-help{{ $errors->has('interview_date') ? ' interview-date-error' : '' }}" @if ($errors->has('interview_date')) aria-invalid="true" @endif>
                <p id="interview-date-help" class="mt-2 text-sm text-slate-600" data-interview-help>「面接予定」を選んだ場合は、本日以降の日付が必須です。</p>
                @error('interview_date')<p id="interview-date-error" class="mt-1 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="mt-6">
            <label for="notes" class="block font-semibold">応募者メモ <span class="text-sm font-normal text-slate-600">任意</span></label>
            <textarea id="notes" name="notes" rows="6" maxlength="5000" @class(['mt-2 w-full rounded-lg border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2', 'border-red-600' => $errors->has('notes'), 'border-slate-500' => ! $errors->has('notes')]) aria-describedby="notes-help{{ $errors->has('notes') ? ' notes-error' : '' }}" @if ($errors->has('notes')) aria-invalid="true" @endif>{{ old('notes', $applicant->notes ?? '') }}</textarea>
            <p id="notes-help" class="mt-2 text-sm text-slate-600">5,000文字以内で入力してください。</p>
            @error('notes')<p id="notes-error" class="mt-1 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
        </div>

        <div class="mt-8 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ $isEditing ? route('applicants.show', ['applicant' => $applicant, ...$indexParameters]) : route('applicants.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-400 px-5 font-semibold hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">キャンセル</a>
            <button type="submit" class="min-h-11 rounded-lg bg-[#0F766E] px-6 font-semibold text-white hover:bg-[#0B5F59] focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60" data-submit-button>{{ $isEditing ? '変更を保存' : '登録する' }}</button>
        </div>
    </form>
@endsection
