<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SessionExpirationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_records_session_timestamps(): void
    {
        Carbon::setTestNow('2026-12-17 10:00:00');
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->assertSame(now()->timestamp, session('auth.login_at'));
        $this->assertSame(now()->timestamp, session('auth.last_activity_at'));
    }

    public function test_activity_before_fifteen_minutes_updates_only_last_activity(): void
    {
        Carbon::setTestNow('2026-12-17 11:00:00');
        $loginAt = now()->subMinutes(30)->timestamp;
        $lastActivityAt = now()->subMinutes(14)->subSeconds(59)->timestamp;

        $this->withSession([
            'auth.login_at' => $loginAt,
            'auth.last_activity_at' => $lastActivityAt,
        ])->actingAs(User::factory()->create())
            ->get('/dashboard')
            ->assertOk();

        $this->assertSame($loginAt, session('auth.login_at'));
        $this->assertSame(now()->timestamp, session('auth.last_activity_at'));
    }

    public function test_fifteen_minutes_of_inactivity_logs_out_before_processing_request(): void
    {
        $response = $this->withSession([
            'auth.login_at' => now()->subHour()->timestamp,
            'auth.last_activity_at' => now()->subMinutes(15)->timestamp,
        ])->actingAs(User::factory()->create())
            ->get('/dashboard');

        $response->assertRedirect('/login')
            ->assertSessionHas('session_expired_message', '安全のため、一定時間操作がなかったのでログアウトしました');
        $this->assertGuest();
    }

    public function test_eight_hour_absolute_limit_logs_out_even_during_activity(): void
    {
        $response = $this->withSession([
            'auth.login_at' => now()->subHours(8)->timestamp,
            'auth.last_activity_at' => now()->subMinute()->timestamp,
        ])->actingAs(User::factory()->create())
            ->get('/dashboard');

        $response->assertRedirect('/login')
            ->assertSessionHas('session_expired_message', '安全のため、ログインの有効時間が終了しました。もう一度ログインしてください。');
        $this->assertGuest();
    }

    public function test_idle_message_has_priority_when_both_limits_are_reached(): void
    {
        $response = $this->withSession([
            'auth.login_at' => now()->subHours(8)->timestamp,
            'auth.last_activity_at' => now()->subMinutes(15)->timestamp,
        ])->actingAs(User::factory()->create())
            ->get('/dashboard');

        $response->assertSessionHas('session_expired_message', '安全のため、一定時間操作がなかったのでログアウトしました');
    }

    public function test_missing_expiration_information_logs_out_without_guessing_a_reason(): void
    {
        $response = $this->actingAs(User::factory()->create())->get('/dashboard');

        $response->assertRedirect('/login')
            ->assertSessionMissing('session_expired_message');
        $this->assertGuest();
    }
}
