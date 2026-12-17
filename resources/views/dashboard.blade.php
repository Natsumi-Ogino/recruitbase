<!DOCTYPE html>
<html lang="ja">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <title>ダッシュボード | {{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-100 text-slate-900">
        <main class="mx-auto max-w-5xl px-6 py-12">
            <div class="flex items-center justify-between rounded-2xl bg-white p-8 shadow-sm">
                <div>
                    <p class="text-sm font-semibold text-blue-700">RecruitBase</p>
                    <h1 class="mt-1 text-3xl font-bold">ダッシュボード</h1>
                    <p class="mt-2 text-slate-600">{{ auth()->user()->name }}さん、ログイン中です。</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg border border-slate-300 bg-white px-4 py-2 font-semibold hover:bg-slate-50">ログアウト</button>
                </form>
            </div>
        </main>
    </body>
</html>
