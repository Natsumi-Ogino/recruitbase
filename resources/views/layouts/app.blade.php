<!DOCTYPE html>
<html lang="ja">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <title>@yield('title') | {{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-[#F6F8F9] text-slate-900 antialiased">
        <header class="sticky top-0 z-30 flex min-h-16 items-center border-b border-[#DCE4E8] bg-white px-4 lg:pl-[272px] lg:pr-8">
            <details class="relative lg:hidden">
                <summary class="cursor-pointer rounded-lg border border-slate-400 px-3 py-2 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">メニュー</summary>
                <nav class="absolute left-0 top-12 z-40 w-56 rounded-xl border border-[#DCE4E8] bg-white p-2 shadow-lg" aria-label="モバイルナビゲーション">
                    <a href="{{ route('dashboard') }}" class="block rounded-lg px-4 py-3 hover:bg-[#F1F7F6]">ダッシュボード</a>
                    <a href="{{ route('applicants.index') }}" class="block rounded-lg px-4 py-3 hover:bg-[#F1F7F6]">応募者一覧</a>
                    <a href="{{ route('applicants.create') }}" class="block rounded-lg px-4 py-3 hover:bg-[#F1F7F6]">応募者を登録</a>
                </nav>
            </details>
            <a href="{{ route('dashboard') }}" class="ml-3 text-lg font-bold text-[#0F766E] lg:hidden">RecruitBase</a>
            <div class="ml-auto flex items-center gap-4">
                <span class="hidden text-sm text-slate-600 sm:inline">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="min-h-11 rounded-lg border border-slate-400 bg-white px-4 text-sm font-semibold hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">ログアウト</button>
                </form>
            </div>
        </header>

        <aside class="fixed inset-y-0 left-0 z-40 hidden w-60 border-r border-[#DCE4E8] bg-white lg:block">
            <a href="{{ route('dashboard') }}" class="flex h-16 items-center border-b border-[#DCE4E8] px-6 text-xl font-bold text-[#0F766E]">RecruitBase</a>
            <nav class="space-y-2 p-4" aria-label="主要ナビゲーション">
                <a href="{{ route('dashboard') }}" @class(['block rounded-lg border-l-4 px-4 py-3 font-semibold', 'border-[#0F766E] bg-[#E7F3F1] text-[#0F766E]' => request()->routeIs('dashboard'), 'border-transparent hover:bg-[#F1F7F6]' => ! request()->routeIs('dashboard')])>ダッシュボード</a>
                <a href="{{ route('applicants.index') }}" @class(['block rounded-lg border-l-4 px-4 py-3 font-semibold', 'border-[#0F766E] bg-[#E7F3F1] text-[#0F766E]' => request()->routeIs('applicants.index', 'applicants.show'), 'border-transparent hover:bg-[#F1F7F6]' => ! request()->routeIs('applicants.index', 'applicants.show')])>応募者一覧</a>
                <a href="{{ route('applicants.create') }}" @class(['block rounded-lg border-l-4 px-4 py-3 font-semibold', 'border-[#0F766E] bg-[#E7F3F1] text-[#0F766E]' => request()->routeIs('applicants.create'), 'border-transparent hover:bg-[#F1F7F6]' => ! request()->routeIs('applicants.create')])>応募者を登録</a>
            </nav>
        </aside>

        <main class="px-4 py-8 sm:px-6 lg:ml-60 lg:px-8">
            <div class="mx-auto max-w-[1600px]">@yield('content')</div>
        </main>
    </body>
</html>
