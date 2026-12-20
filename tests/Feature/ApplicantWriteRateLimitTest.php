<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicantWriteRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_twenty_first_write_from_same_ip_is_rejected_without_affecting_another_ip(): void
    {
        $user = User::factory()->create();
        $now = now()->timestamp;
        $session = ['auth.login_at' => $now, 'auth.last_activity_at' => $now];

        for ($attempt = 1; $attempt <= 20; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
                ->withSession($session)->actingAs($user)
                ->post('/applicants', [])
                ->assertSessionHasErrors('name');
        }

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
            ->withSession($session)->actingAs($user)
            ->post('/applicants', [])
            ->assertStatus(429)
            ->assertSee('操作回数が上限に達しました。しばらく待ってから再度お試しください。');

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.11'])
            ->withSession($session)->actingAs($user)
            ->post('/applicants', [])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('applicants', 0);
    }
}
