<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicantWriteRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_write_routes_share_the_minute_limit_while_reads_are_excluded(): void
    {
        $applicant = Applicant::factory()->create();
        $user = User::factory()->create();
        $now = now()->timestamp;
        $session = ['auth.login_at' => $now, 'auth.last_activity_at' => $now];
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
            ->withSession($session)
            ->actingAs($user);

        for ($read = 1; $read <= 25; $read++) {
            $this->get(route('applicants.index'))->assertOk();
        }

        for ($attempt = 1; $attempt <= 20; $attempt++) {
            (match ($attempt % 4) {
                1 => $this->post(route('applicants.store'), []),
                2 => $this->patch(route('applicants.update', $applicant), []),
                3 => $this->patch(route('applicants.selection.update', $applicant), []),
                0 => $this->delete(route('applicants.destroy', $applicant), []),
            })->assertRedirect();
        }

        $this->post(route('applicants.store'), [])
            ->assertStatus(429)
            ->assertSee('操作回数が上限に達しました。しばらく待ってから再度お試しください。');

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.11'])
            ->withSession($session)->actingAs($user)
            ->post('/applicants', [])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseHas('applicants', [
            'id' => $applicant->id,
            'lock_version' => 0,
            'deleted_at' => null,
        ]);
        $this->assertDatabaseCount('applicants', 1);
    }

    public function test_hourly_limit_rejects_the_next_write_without_changing_data(): void
    {
        $applicant = Applicant::factory()->create();
        $user = User::factory()->create();
        $ipAddress = '192.0.2.20';
        $now = now()->timestamp;

        $this->withServerVariables(['REMOTE_ADDR' => $ipAddress])
            ->withSession(['auth.login_at' => $now, 'auth.last_activity_at' => $now])
            ->actingAs($user);

        for ($minute = 1; $minute <= 6; $minute++) {
            for ($attempt = 1; $attempt <= 20; $attempt++) {
                $this->post(route('applicants.store'), [])->assertRedirect();
            }

            $this->travel(61)->seconds();
        }

        $this->delete(route('applicants.destroy', $applicant), ['lock_version' => 0])
            ->assertStatus(429)
            ->assertSee('操作回数が上限に達しました。しばらく待ってから再度お試しください。');

        $this->assertDatabaseHas('applicants', [
            'id' => $applicant->id,
            'lock_version' => 0,
            'deleted_at' => null,
        ]);
    }
}
