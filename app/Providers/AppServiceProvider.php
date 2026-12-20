<?php

namespace App\Providers;

use App\Listeners\RecordLoginSession;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(Login::class, RecordLoginSession::class);

        RateLimiter::for('applicant-writes', function (Request $request): array {
            $message = '操作回数が上限に達しました。しばらく待ってから再度お試しください。';
            $response = fn () => response()->view('errors.applicant-write-limit', ['message' => $message], 429);

            return [
                Limit::perMinute(20)->by('minute:'.$request->ip())->response($response),
                Limit::perHour(120)->by('hour:'.$request->ip())->response($response),
            ];
        });
    }
}
