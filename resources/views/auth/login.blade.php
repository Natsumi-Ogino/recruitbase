<!DOCTYPE html>
<html lang="ja">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <title>ログイン | {{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
        <main class="mx-auto flex min-h-screen max-w-md items-center px-6 py-12">
            <section class="w-full rounded-2xl bg-white p-8 shadow-lg" aria-labelledby="login-heading">
                <p class="text-sm font-semibold text-blue-700">採用管理を、見やすく安全に。</p>
                <h1 id="login-heading" class="mt-2 text-3xl font-bold">RecruitBase</h1>
                <p class="mt-2 text-sm text-slate-600">採用担当者としてログインしてください。</p>

                @if (session('session_expired_message'))
                    <div class="mt-6 rounded-lg border border-blue-300 bg-blue-50 p-4 text-sm text-blue-900" role="status">
                        {{ session('session_expired_message') }}
                    </div>
                @endif

                <aside class="mt-6 rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm" aria-labelledby="demo-notice-heading">
                    <h2 id="demo-notice-heading" class="font-bold">デモ利用時のお願い</h2>
                    <p class="mt-1">このアプリはポートフォリオ用のデモです。実在する人物の個人情報は入力しないでください。</p>
                </aside>

                @if ($demoEnabled)
                    <section class="mt-6 rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm" aria-labelledby="demo-account-heading">
                        <h2 id="demo-account-heading" class="font-bold">デモアカウント</h2>
                        <dl class="mt-2 space-y-1 break-all">
                            <div>
                                <dt class="inline font-semibold">メールアドレス：</dt>
                                <dd class="inline" id="demo-email">{{ $demoEmail }}</dd>
                            </div>
                            <div>
                                <dt class="inline font-semibold">パスワード：</dt>
                                <dd class="inline" id="demo-password">{{ $demoPassword }}</dd>
                            </div>
                        </dl>
                        <button type="button" id="fill-demo-credentials" class="mt-3 rounded-md border border-blue-300 bg-white px-3 py-2 font-semibold text-blue-800 hover:bg-blue-100">デモ情報を入力</button>
                        <p class="mt-3 text-slate-600">デモデータは毎日午前4時ごろ初期状態へ戻ります。</p>
                    </section>
                @endif

                @if ($errors->any())
                    <div class="mt-6 rounded-lg border border-red-300 bg-red-50 p-4 text-sm text-red-800" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-5">
                    @csrf

                    <div>
                        <label for="email" class="block text-sm font-semibold">メールアドレス</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus class="mt-2 w-full rounded-lg border border-slate-300 px-4 py-3 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-200">
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-semibold">パスワード</label>
                        <input id="password" name="password" type="password" autocomplete="current-password" required class="mt-2 w-full rounded-lg border border-slate-300 px-4 py-3 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-200">
                    </div>

                    <button type="submit" class="w-full rounded-lg bg-blue-700 px-4 py-3 font-bold text-white hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-400 focus:ring-offset-2">ログイン</button>
                </form>
            </section>
        </main>
        @if ($demoEnabled)
            <script>
                document.getElementById('fill-demo-credentials').addEventListener('click', () => {
                    document.getElementById('email').value = document.getElementById('demo-email').textContent.trim();
                    document.getElementById('password').value = document.getElementById('demo-password').textContent;
                    document.querySelector('button[type="submit"]').focus();
                });
            </script>
        @endif
    </body>
</html>
