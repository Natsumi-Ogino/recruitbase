<?php

namespace Tests\Feature;

use App\Models\User;
use App\Providers\AppServiceProvider;
use Database\Seeders\JobPositionSeeder;
use Database\Seeders\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_has_safe_headers_without_https_only_settings(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $this->assertSecurityHeaders($response);
        $response->assertHeaderMissing('Strict-Transport-Security');

        $this->assertFalse((bool) config('session.secure'));
        $this->assertTrue(config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));
    }

    public function test_authenticated_page_has_safe_headers(): void
    {
        $this->seed([StatusSeeder::class, JobPositionSeeder::class]);
        $now = now()->timestamp;

        $response = $this->actingAs(User::factory()->create())
            ->withSession([
                'auth.login_at' => $now,
                'auth.last_activity_at' => $now,
            ])
            ->get('/dashboard');

        $response->assertOk();
        $this->assertSecurityHeaders($response);
    }

    public function test_production_login_form_uses_configured_https_origin(): void
    {
        $this->app->instance('env', 'production');
        config(['app.url' => 'https://recruitbase.example', 'app.trusted_proxies' => '']);
        $this->app->getProvider(AppServiceProvider::class)->boot();

        $this->get('http://internal.example/login')
            ->assertOk()
            ->assertSee('action="https://recruitbase.example/login"', false);
    }

    public function test_web_redirect_has_safe_headers(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/login');
        $this->assertSecurityHeaders($response);
    }

    private function assertSecurityHeaders(TestResponse $response): void
    {
        $response->assertHeader('Cache-Control', 'no-store, private');
        $response->assertHeader(
            'Content-Security-Policy',
            "base-uri 'self'; form-action 'self'; frame-ancestors 'none'; object-src 'none'",
        );
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->assertHeader('Referrer-Policy', 'no-referrer');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');

        $contentSecurityPolicy = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringNotContainsString('script-src', $contentSecurityPolicy);
        $this->assertStringNotContainsString('style-src', $contentSecurityPolicy);
        $this->assertStringNotContainsString('upgrade-insecure-requests', $contentSecurityPolicy);
    }
}
