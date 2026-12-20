<!DOCTYPE html>
<html lang="ja">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <title>操作回数の上限 | {{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen items-center justify-center bg-[#F6F8F9] p-4 text-slate-900 antialiased">
        <main class="w-full max-w-2xl rounded-xl border border-amber-300 bg-white p-6 shadow-sm sm:p-8">
            <p class="font-bold text-[#0F766E]">RecruitBase</p>
            <h1 class="mt-3 text-2xl font-bold">操作を続けられませんでした</h1>
            <p class="mt-4 text-slate-700">{{ $message }}</p>
            <a href="{{ route('applicants.index') }}" class="mt-6 inline-flex min-h-11 items-center justify-center rounded-lg bg-[#0F766E] px-5 font-semibold text-white hover:bg-[#0B5F59] focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">応募者一覧へ戻る</a>
        </main>
    </body>
</html>
