<?php

namespace App\Providers;

use App\Listeners\RecordLoginSession;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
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
        TrustProxies::at($this->app->environment('production') ? $this->trustedProxyAddresses() : []);
        TrustProxies::withHeaders(Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);

        if ($this->app->environment('production') && parse_url((string) config('app.url'), PHP_URL_SCHEME) === 'https') {
            URL::useOrigin(config('app.url'));
            URL::forceHttps();
        }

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

    /** @return list<string> */
    private function trustedProxyAddresses(): array
    {
        $addresses = [];

        foreach (explode(',', (string) config('app.trusted_proxies')) as $entry) {
            $entry = trim($entry);

            if ($entry === '') {
                continue;
            }

            [$address, $prefix] = array_pad(explode('/', $entry, 2), 2, null);

            if (! filter_var($address, FILTER_VALIDATE_IP)) {
                return [];
            }

            $maximumPrefix = str_contains($address, ':') ? 128 : 32;

            if ($prefix !== null && (! ctype_digit($prefix) || (int) $prefix < 1 || (int) $prefix > $maximumPrefix)) {
                return [];
            }

            $addresses[] = $entry;
        }

        return $addresses;
    }
}
