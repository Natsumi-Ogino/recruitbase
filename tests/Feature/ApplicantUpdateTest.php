<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\JobPosition;
use App\Models\Status;
use App\Models\User;
use Database\Seeders\JobPositionSeeder;
use Database\Seeders\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ApplicantUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed([StatusSeeder::class, JobPositionSeeder::class]);
    }

    public function test_guest_cannot_view_or_submit_edit_form(): void
    {
        $applicant = $this->createApplicant();

        $this->get(route('applicants.edit', $applicant))->assertRedirect('/login');
        $this->patch(route('applicants.update', $applicant), $this->validPayload($applicant))->assertRedirect('/login');
        $this->assertSame('編集前', $applicant->fresh()->name);
    }

    public function test_edit_form_shows_current_values_and_version(): void
    {
        $applicant = $this->createApplicant([
            'phone' => '090-1234-5678', 'university' => '架空大学', 'faculty' => '工学部',
            'interview_date' => today()->addWeek(), 'notes' => '編集前メモ',
        ]);

        $this->getAsAuthenticatedUser(route('applicants.edit', $applicant))
            ->assertOk()->assertSee('応募者情報を編集')
            ->assertSee('実在する人物の個人情報は入力しないでください。')
            ->assertSee('value="編集前"', false)->assertSee('value="edit-before@example.com"', false)
            ->assertSee('value="090-1234-5678"', false)->assertSee('編集前メモ');
    }

    public function test_allowed_fields_are_updated_normalized_and_version_is_incremented(): void
    {
        $applicant = $this->createApplicant();
        $response = $this->patchAsAuthenticatedUser(route('applicants.update', $applicant), $this->validPayload($applicant, [
            'name' => '　編集後 花子　', 'email' => ' UPDATED@EXAMPLE.COM ',
            'phone' => '０９０－１２３４－５６７８', 'deleted_at' => now(), 'id' => 999999,
        ]));

        $response->assertRedirect(route('applicants.show', $applicant))
            ->assertSessionHas('success', '応募者情報を更新しました。');
        $applicant->refresh();
        $this->assertSame('編集後 花子', $applicant->name);
        $this->assertSame('updated@example.com', $applicant->email);
        $this->assertSame('090-1234-5678', $applicant->phone);
        $this->assertSame(1, $applicant->lock_version);
        $this->assertNull($applicant->deleted_at);
        $this->assertNotSame(999999, $applicant->id);
    }

    public function test_own_email_is_allowed_but_another_soft_deleted_email_is_rejected(): void
    {
        $applicant = $this->createApplicant();
        $this->patchAsAuthenticatedUser(route('applicants.update', $applicant), $this->validPayload($applicant))->assertValid();

        $other = $this->createApplicant(['email' => 'used@example.com']);
        $other->delete();
        $applicant->refresh();

        $this->patchAsAuthenticatedUser(route('applicants.update', $applicant), $this->validPayload($applicant, [
            'email' => ' USED@EXAMPLE.COM ',
        ]))->assertInvalid(['email']);
        $this->assertSame('edit-before@example.com', $applicant->fresh()->email);
    }

    public function test_update_uses_registration_business_validation(): void
    {
        $applicant = $this->createApplicant();
        $this->patchAsAuthenticatedUser(route('applicants.update', $applicant), $this->validPayload($applicant, [
            'name_kana' => 'ひらがな', 'job_position_id' => 999999,
            'application_date' => today()->addDay()->toDateString(),
            'status_id' => $this->interviewScheduledStatus()->id, 'interview_date' => null,
        ]))->assertInvalid(['name_kana', 'job_position_id', 'application_date', 'interview_date']);
    }

    public function test_stale_version_returns_409_without_overwriting_newer_data(): void
    {
        $applicant = $this->createApplicant();
        $firstPayload = $this->validPayload($applicant, ['name' => '先に保存した名前']);
        $stalePayload = $this->validPayload($applicant, ['name' => '古い画面の名前']);

        $this->patchAsAuthenticatedUser(route('applicants.update', $applicant), $firstPayload)->assertRedirect();
        $this->patchAsAuthenticatedUser(route('applicants.update', $applicant), $stalePayload)
            ->assertStatus(409)->assertSee('最新の情報を確認してください')->assertSee('最新情報を確認する');

        $applicant->refresh();
        $this->assertSame('先に保存した名前', $applicant->name);
        $this->assertSame(1, $applicant->lock_version);
    }

    public function test_validated_index_conditions_are_preserved(): void
    {
        $applicant = $this->createApplicant();
        $query = 'name=%E5%B1%B1%E7%94%B0&job_position=engineer&status=document_screening&sort=interview_date_asc&page=2';

        $this->getAsAuthenticatedUser(route('applicants.edit', $applicant).'?'.$query)
            ->assertOk()->assertViewHas('indexParameters', [
                'name' => '山田', 'job_position' => 'engineer', 'status' => 'document_screening',
                'sort' => 'interview_date_asc', 'page' => 2,
            ]);

        $response = $this->patchAsAuthenticatedUser(route('applicants.update', $applicant), $this->validPayload($applicant, [
            '_index_name' => '山田', '_index_job_position' => 'engineer',
            '_index_status' => 'document_screening', '_index_sort' => 'interview_date_asc', '_index_page' => 2,
        ]));

        $response->assertRedirect(route('applicants.show', [
            'applicant' => $applicant, 'name' => '山田', 'job_position' => 'engineer',
            'status' => 'document_screening', 'sort' => 'interview_date_asc', 'page' => 2,
        ]));
    }

    public function test_missing_and_soft_deleted_applicants_return_404(): void
    {
        $applicant = $this->createApplicant();
        $applicant->delete();

        $this->getAsAuthenticatedUser('/applicants/999999/edit')->assertNotFound();
        $this->getAsAuthenticatedUser(route('applicants.edit', $applicant))->assertNotFound();
    }

    /** @param array<string, mixed> $attributes */
    private function createApplicant(array $attributes = []): Applicant
    {
        return Applicant::factory()->create(array_replace([
            'name' => '編集前', 'name_kana' => 'ヘンシュウマエ', 'email' => 'edit-before@example.com',
            'job_position_id' => $this->jobPosition()->id, 'application_date' => today(),
            'status_id' => $this->documentScreeningStatus()->id,
        ], $attributes));
    }

    /** @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function validPayload(Applicant $applicant, array $overrides = []): array
    {
        return array_replace([
            'name' => $applicant->name, 'name_kana' => $applicant->name_kana, 'email' => $applicant->email,
            'phone' => $applicant->phone, 'university' => $applicant->university, 'faculty' => $applicant->faculty,
            'job_position_id' => $applicant->job_position_id, 'application_date' => $applicant->application_date->toDateString(),
            'status_id' => $applicant->status_id, 'interview_date' => $applicant->interview_date?->toDateString(),
            'notes' => $applicant->notes, 'lock_version' => $applicant->lock_version ?? 0,
        ], $overrides);
    }

    private function getAsAuthenticatedUser(string $uri): TestResponse
    {
        $now = now()->timestamp;

        return $this->withSession(['auth.login_at' => $now, 'auth.last_activity_at' => $now])
            ->actingAs(User::factory()->create())->get($uri);
    }

    /** @param array<string, mixed> $data */
    private function patchAsAuthenticatedUser(string $uri, array $data): TestResponse
    {
        $now = now()->timestamp;

        return $this->withSession(['auth.login_at' => $now, 'auth.last_activity_at' => $now])
            ->actingAs(User::factory()->create())->patch($uri, $data);
    }

    private function jobPosition(): JobPosition
    {
        return JobPosition::query()->where('code', 'engineer')->firstOrFail();
    }

    private function documentScreeningStatus(): Status
    {
        return Status::query()->where('code', 'document_screening')->firstOrFail();
    }

    private function interviewScheduledStatus(): Status
    {
        return Status::query()->where('code', 'interview_scheduled')->firstOrFail();
    }
}
