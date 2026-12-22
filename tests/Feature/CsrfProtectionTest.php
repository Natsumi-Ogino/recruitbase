<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CsrfProtectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->detectEnvironment(fn (): string => 'production');
    }

    public function test_applicant_creation_without_csrf_token_is_rejected_without_writing(): void
    {
        $this->asAuthenticatedUser()
            ->post(route('applicants.store'), ['name' => '不正な登録'])
            ->assertStatus(419);

        $this->assertDatabaseCount('applicants', 0);
    }

    public function test_applicant_update_without_csrf_token_is_rejected_without_writing(): void
    {
        $applicant = Applicant::factory()->create(['name' => '更新前']);

        $this->asAuthenticatedUser()
            ->patch(route('applicants.update', $applicant), ['name' => '不正な更新'])
            ->assertStatus(419);

        $this->assertSame('更新前', $applicant->fresh()->name);
    }

    public function test_selection_update_without_csrf_token_is_rejected_without_writing(): void
    {
        $applicant = Applicant::factory()->create();
        $statusId = $applicant->status_id;

        $this->asAuthenticatedUser()
            ->patch(route('applicants.selection.update', $applicant), ['status_id' => $statusId + 1])
            ->assertStatus(419);

        $this->assertSame($statusId, $applicant->fresh()->status_id);
    }

    public function test_applicant_deletion_without_csrf_token_is_rejected_without_writing(): void
    {
        $applicant = Applicant::factory()->create();

        $this->asAuthenticatedUser()
            ->delete(route('applicants.destroy', $applicant))
            ->assertStatus(419);

        $this->assertDatabaseHas('applicants', [
            'id' => $applicant->id,
            'deleted_at' => null,
        ]);
    }

    private function asAuthenticatedUser(): self
    {
        $now = now()->timestamp;

        return $this->withSession([
            'auth.login_at' => $now,
            'auth.last_activity_at' => $now,
        ])->actingAs(User::factory()->create());
    }
}
