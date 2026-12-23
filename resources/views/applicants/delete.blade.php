@extends('layouts.app')

@section('title', '応募者の削除確認')

@section('content')
    <div class="mx-auto max-w-2xl">
        <a href="{{ route('applicants.show', ['applicant' => $applicant, ...$indexParameters]) }}" class="font-semibold text-blue-700 hover:underline">応募者詳細へ戻る</a>

        <section class="mt-6 rounded-xl border border-red-300 bg-white p-6 shadow-sm" aria-labelledby="delete-confirmation-heading">
            <h1 id="delete-confirmation-heading" class="text-2xl font-bold">応募者を削除しますか？</h1>
            <p class="mt-4">「{{ $applicant->name }}」を削除します。</p>
            <p class="mt-2 text-slate-700">削除後は画面から元に戻せません。デモデータは毎日午前4時ごろ初期状態へ戻ります。</p>

            <form method="POST" action="{{ route('applicants.destroy', $applicant) }}" class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                @csrf
                @method('DELETE')
                <input type="hidden" name="lock_version" value="{{ $applicant->lock_version }}">
                @foreach ($indexParameters as $key => $value)<input type="hidden" name="_index_{{ $key === 'job_position' ? 'job_position' : $key }}" value="{{ $value }}">@endforeach
                <a href="{{ route('applicants.show', ['applicant' => $applicant, ...$indexParameters]) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-400 px-5 font-semibold hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">キャンセル</a>
                <button type="submit" class="min-h-11 rounded-lg bg-red-700 px-5 font-semibold text-white hover:bg-red-800 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">削除する</button>
            </form>
        </section>
    </div>
@endsection
