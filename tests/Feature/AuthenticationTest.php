<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_only_the_login_page_from_the_authentication_routes(): void
    {
        $this->get('/login')->assertOk()->assertSee('RecruitBase');

        foreach (['/register', '/forgot-password', '/two-factor-challenge', '/user/passkeys'] as $uri) {
            $this->get($uri)->assertNotFound();
        }
    }

    public function test_demo_credentials_are_shown_only_in_demo_mode_with_safe_input_and_copy_controls(): void
    {
        $password = str_repeat('x', 15);
        config()->set('demo.enabled', true);
        config()->set('demo.user.email', 'demo@recruitbase.example');
        config()->set('demo.user.password', $password);

        $response = $this->get('/login')
            ->assertOk()
            ->assertSee('demo@recruitbase.example')
            ->assertSee($password)
            ->assertSee('data-fill-demo-credentials', false)
            ->assertSee('aria-live="polite"', false)
            ->assertSee('共有端末では、コピーした認証情報の取り扱いに注意してください。')
            ->assertDontSee('form.submit()', false)
            ->assertDontSee('localStorage', false)
            ->assertDontSee('sessionStorage', false)
            ->assertDontSee('data-copy-value', false)
            ->assertDontSee('id="fill-demo-credentials"', false);

        $this->assertSame(2, substr_count($response->getContent(), 'data-copy-credential'));
        $this->assertSame(2, substr_count($response->getContent(), 'aria-describedby="credential-copy-status"'));
    }

    public function test_demo_credentials_are_hidden_when_demo_mode_is_disabled(): void
    {
        config()->set('demo.enabled', false);
        config()->set('demo.user.email', 'demo@recruitbase.example');
        config()->set('demo.user.password', str_repeat('x', 15));

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('デモアカウント')
            ->assertDontSee('demo@recruitbase.example');
    }

    public function test_guest_is_redirected_from_dashboard_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_user_can_log_in_with_a_normalized_email_and_session_is_regenerated(): void
    {
        $user = User::factory()->create([
            'email' => 'demo@recruitbase.example',
            'password' => Hash::make('a-secure-demo-password'),
        ]);
        $previousSessionId = session()->getId();

        $response = $this->post('/login', [
            'email' => '  DEMO@RECRUITBASE.EXAMPLE  ',
            'password' => 'a-secure-demo-password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($previousSessionId, session()->getId());
    }

    public function test_failed_login_uses_the_same_message_for_unknown_email_and_wrong_password(): void
    {
        User::factory()->create([
            'email' => 'demo@recruitbase.example',
            'password' => Hash::make('a-secure-demo-password'),
        ]);

        $unknownEmail = $this->from('/login')->post('/login', [
            'email' => 'unknown@recruitbase.example',
            'password' => 'wrong-password',
        ]);
        $unknownEmail->assertSessionHasErrors([
            'email' => trans('auth.failed'),
        ]);

        $wrongPassword = $this->from('/login')->post('/login', [
            'email' => 'demo@recruitbase.example',
            'password' => 'wrong-password',
        ]);
        $wrongPassword->assertSessionHasErrors([
            'email' => trans('auth.failed'),
        ]);

        $unknownEmail->assertRedirect('/login');
        $wrongPassword->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_sixth_failed_login_attempt_is_rate_limited_by_normalized_email_and_ip(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->from('/login')->post('/login', [
                'email' => $attempt % 2 === 0 ? ' DEMO@RECRUITBASE.EXAMPLE ' : 'demo@recruitbase.example',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->from('/login')->post('/login', [
            'email' => 'demo@recruitbase.example',
            'password' => 'wrong-password',
        ])->assertTooManyRequests();
    }

    public function test_user_can_log_out_and_the_session_is_invalidated(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        session()->put('sensitive-value', 'must-be-removed');

        $this->post('/logout')
            ->assertRedirect('/login')
            ->assertSessionMissing('sensitive-value');

        $this->assertGuest();
        $this->get('/logout')->assertMethodNotAllowed();
    }
}
