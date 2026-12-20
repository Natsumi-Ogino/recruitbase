<!DOCTYPE html>
<html lang="ja">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <title>最新の情報を確認してください | {{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen items-center justify-center bg-[#F6F8F9] p-4 text-slate-900 antialiased">
        <main class="w-full max-w-2xl rounded-xl border border-amber-300 bg-white p-6 shadow-sm sm:p-8">
            <p class="font-bold text-[#0F766E]">RecruitBase</p>
            <h1 class="mt-3 text-2xl font-bold">最新の情報を確認してください</h1>
            <p class="mt-4 text-slate-700">別の操作によって応募者情報が更新されました。最新の内容を確認してから、もう一度変更してください。</p>
            <a href="{{ route('applicants.show', $applicantId) }}" class="mt-6 inline-flex min-h-11 items-center justify-center rounded-lg bg-[#0F766E] px-5 font-semibold text-white hover:bg-[#0B5F59] focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">最新情報を確認する</a>
        </main>
    </body>
</html>
