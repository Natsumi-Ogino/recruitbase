<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpiredSessionWriteProtectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_session_cannot_create_an_applicant(): void
    {
        $this->asUserWithExpiredSession()
            ->post(route('applicants.store'), ['name' => '不正な登録'])
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseCount('applicants', 0);
    }

    public function test_expired_session_cannot_update_an_applicant(): void
    {
        $applicant = Applicant::factory()->create(['name' => '更新前']);

        $this->asUserWithExpiredSession()
            ->patch(route('applicants.update', $applicant), ['name' => '不正な更新'])
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertSame('更新前', $applicant->fresh()->name);
    }

    public function test_expired_session_cannot_update_selection_information(): void
    {
        $applicant = Applicant::factory()->create();
        $statusId = $applicant->status_id;

        $this->asUserWithExpiredSession()
            ->patch(route('applicants.selection.update', $applicant), ['status_id' => $statusId + 1])
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertSame($statusId, $applicant->fresh()->status_id);
    }

    public function test_expired_session_cannot_delete_an_applicant(): void
    {
        $applicant = Applicant::factory()->create();

        $this->asUserWithExpiredSession()
            ->delete(route('applicants.destroy', $applicant))
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseHas('applicants', [
            'id' => $applicant->id,
            'deleted_at' => null,
        ]);
    }

    private function asUserWithExpiredSession(): self
    {
        return $this->withSession([
            'auth.login_at' => now()->subHour()->timestamp,
            'auth.last_activity_at' => now()->subMinutes(15)->timestamp,
        ])->actingAs(User::factory()->create());
    }
}
