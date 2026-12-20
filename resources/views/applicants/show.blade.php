@extends('layouts.app')

@section('title', $applicant->name)

@section('content')
    @if (session('success'))
        <div class="mb-6 rounded-xl border border-emerald-300 bg-emerald-50 p-4 text-emerald-900" role="status">
            <p class="font-bold">{{ session('success') }}</p>
        </div>
    @endif
    <a href="{{ route('applicants.index', $indexParameters) }}" class="font-semibold text-blue-700 hover:underline">応募者一覧へ戻る</a>
    <h1 class="mt-4 text-3xl font-bold">{{ $applicant->name }}</h1>
    <dl class="mt-6 grid gap-px overflow-hidden rounded-xl border border-[#DCE4E8] bg-[#DCE4E8] sm:grid-cols-2">
        @foreach (['フリガナ' => $applicant->name_kana, 'メールアドレス' => $applicant->email, '電話番号' => $applicant->phone ?: '未登録', '大学・学校名' => $applicant->university ?: '未登録', '学部・学科' => $applicant->faculty ?: '未登録', '応募職種' => $applicant->jobPosition->name, '応募日' => $applicant->application_date->format('Y年n月j日'), '選考ステータス' => $applicant->status->name, '面接予定日' => $applicant->interview_date?->format('Y年n月j日') ?? '未登録', 'メモ' => $applicant->notes ?: '未登録'] as $label => $value)
            <div class="bg-white p-5"><dt class="text-sm font-semibold text-slate-600">{{ $label }}</dt><dd class="mt-2 whitespace-pre-wrap break-words">{{ $value }}</dd></div>
        @endforeach
    </dl>
@endsection
