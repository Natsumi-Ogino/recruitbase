@extends('layouts.app')

@section('title', 'ダッシュボード')

@section('content')
    <section class="rounded-xl border border-[#DCE4E8] bg-white p-6 shadow-sm">
        <p class="text-sm font-semibold text-[#0F766E]">RecruitBase</p>
        <h1 class="mt-1 text-3xl font-bold">ダッシュボード</h1>
        <p class="mt-2 text-slate-600">{{ auth()->user()->name }}さん、ログイン中です。</p>
        <a href="{{ route('applicants.index') }}" class="mt-6 inline-flex min-h-11 items-center rounded-lg bg-[#0F766E] px-4 font-semibold text-white hover:bg-[#0B5F59] focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">応募者一覧を見る</a>
    </section>
@endsection
