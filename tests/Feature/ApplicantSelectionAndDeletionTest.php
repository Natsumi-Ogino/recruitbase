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
use Tests\TestCase;

class ApplicantSelectionAndDeletionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed([StatusSeeder::class, JobPositionSeeder::class]);
    }

    public function test_guest_cannot_update_selection_or_delete(): void
    {
        $applicant = $this->applicant();
        $this->patch(route('applicants.selection.update', $applicant), [])->assertRedirect('/login');
        $this->get(route('applicants.delete', $applicant))->assertRedirect('/login');
        $this->delete(route('applicants.destroy', $applicant), [])->assertRedirect('/login');
        $this->assertDatabaseHas('applicants', ['id' => $applicant->id, 'deleted_at' => null]);
    }

    public function test_date_inputs_preserve_empty_and_saved_values_across_applicant_forms(): void
    {
        $applicant = $this->applicant(['interview_date' => null]);
        $dateInput = 'id="interview_date" name="interview_date" type="date" value="';

        $this->asUser()->get(route('applicants.create'))->assertOk()
            ->assertSeeHtml('id="application_date" name="application_date" type="date" value=""')
            ->assertSeeHtml($dateInput.'"');
        $this->get(route('applicants.edit', $applicant))->assertOk()->assertSeeHtml($dateInput.'"');
        $this->get(route('applicants.show', $applicant))->assertOk()
            ->assertSeeHtml($dateInput.'"')
            ->assertSee('入力内容は「更新する」を押すと保存されます。');

        $date = today()->addWeek()->toDateString();
        $applicant->update(['interview_date' => $date]);

        $this->get(route('applicants.edit', $applicant))->assertOk()->assertSeeHtml($dateInput.$date.'"');
        $this->get(route('applicants.show', $applicant))->assertOk()->assertSeeHtml($dateInput.$date.'"');
    }

    public function test_selection_update_changes_only_selection_fields_and_increments_version(): void
    {
        $applicant = $this->applicant();
        $scheduled = Status::query()->where('code', 'interview_scheduled')->firstOrFail();

        $this->asUser()->patch(route('applicants.selection.update', $applicant), [
            'status_id' => $scheduled->id,
            'interview_date' => today()->addDay()->toDateString(),
            'lock_version' => 0,
            'name' => '改ざん',
        ])->assertRedirect(route('applicants.show', $applicant))->assertSessionHas('success', '選考情報を更新しました。');

        $applicant->refresh();
        $this->assertSame($scheduled->id, $applicant->status_id);
        $this->assertSame('元の氏名', $applicant->name);
        $this->assertSame(1, $applicant->lock_version);
    }

    public function test_interview_scheduled_requires_today_or_later_but_other_status_preserves_date(): void
    {
        $applicant = $this->applicant(['interview_date' => today()->subDay()]);
        $scheduled = Status::query()->where('code', 'interview_scheduled')->firstOrFail();
        $interviewed = Status::query()->where('code', 'interviewed')->firstOrFail();

        $this->asUser()->patch(route('applicants.selection.update', $applicant), [
            'status_id' => $scheduled->id, 'interview_date' => null, 'lock_version' => 0,
        ])->assertInvalid(['interview_date']);

        $this->asUser()->patch(route('applicants.selection.update', $applicant), [
            'status_id' => $interviewed->id, 'interview_date' => today()->subDay()->toDateString(), 'lock_version' => 0,
        ])->assertValid();
        $this->assertTrue($applicant->fresh()->interview_date->equalTo(today()->subDay()));
    }

    public function test_delete_soft_deletes_and_increments_version(): void
    {
        $applicant = $this->applicant();

        $this->asUser()->delete(route('applicants.destroy', $applicant), ['lock_version' => 0])
            ->assertRedirect(route('applicants.index'))->assertSessionHas('success', '応募者を削除しました。');

        $deleted = Applicant::withTrashed()->findOrFail($applicant->id);
        $this->assertNotNull($deleted->deleted_at);
        $this->assertSame(1, $deleted->lock_version);
        $this->asUser()->get(route('applicants.show', $applicant))->assertNotFound();
    }

    public function test_stale_selection_update_and_delete_return_409_without_changes(): void
    {
        $applicant = $this->applicant();
        Applicant::query()->whereKey($applicant->id)->update(['lock_version' => 1, 'name' => '新しい状態']);
        $status = Status::query()->where('code', 'interviewed')->firstOrFail();

        $this->asUser()->patch(route('applicants.selection.update', $applicant), [
            'status_id' => $status->id, 'interview_date' => null, 'lock_version' => 0,
        ])->assertStatus(409);
        $this->asUser()->delete(route('applicants.destroy', $applicant), ['lock_version' => 0])->assertStatus(409);

        $applicant->refresh();
        $this->assertSame('新しい状態', $applicant->name);
        $this->assertNull($applicant->deleted_at);
    }

    public function test_detail_shows_overdue_warning_and_delete_confirmation(): void
    {
        $scheduled = Status::query()->where('code', 'interview_scheduled')->firstOrFail();
        $applicant = $this->applicant(['status_id' => $scheduled->id, 'interview_date' => today()->subDay()]);

        $this->asUser()->get(route('applicants.show', $applicant))->assertOk()
            ->assertSee('選考状況の更新が必要です')->assertSee('応募者を削除しますか？')->assertSee('「元の氏名」を削除します。')
            ->assertSee(route('applicants.delete', $applicant), false);
    }

    public function test_delete_confirmation_page_does_not_change_data_and_preserves_index_conditions(): void
    {
        $applicant = $this->applicant();

        $this->asUser()->get(route('applicants.delete', [
            'applicant' => $applicant,
            'name' => '山田',
            'job_position' => 'engineer',
            'status' => 'document_screening',
            'sort' => 'interview_date_asc',
            'page' => 2,
        ]))->assertOk()
            ->assertSee('応募者を削除しますか？')
            ->assertSee('「元の氏名」を削除します。')
            ->assertSeeHtml('name="_index_name" value="山田"')
            ->assertSeeHtml('name="_index_job_position" value="engineer"')
            ->assertSeeHtml('name="_index_status" value="document_screening"')
            ->assertSeeHtml('name="_index_sort" value="interview_date_asc"')
            ->assertSeeHtml('name="_index_page" value="2"');

        $this->assertDatabaseHas('applicants', [
            'id' => $applicant->id,
            'deleted_at' => null,
            'lock_version' => 0,
        ]);
    }

    public function test_selection_update_and_delete_preserve_validated_index_conditions(): void
    {
        $parameters = [
            '_index_name' => '山田', '_index_job_position' => 'engineer',
            '_index_status' => 'document_screening', '_index_sort' => 'interview_date_asc', '_index_page' => 2,
        ];
        $expected = [
            'name' => '山田', 'job_position' => 'engineer', 'status' => 'document_screening',
            'sort' => 'interview_date_asc', 'page' => 2,
        ];
        $status = Status::query()->where('code', 'interviewed')->firstOrFail();
        $updated = $this->applicant();

        $this->asUser()->patch(route('applicants.selection.update', $updated), [
            'status_id' => $status->id, 'interview_date' => null, 'lock_version' => 0, ...$parameters,
        ])->assertRedirect(route('applicants.show', ['applicant' => $updated, ...$expected]));

        $deleted = $this->applicant(['email' => 'delete@example.com']);
        $this->asUser()->delete(route('applicants.destroy', $deleted), [
            'lock_version' => 0, ...$parameters,
        ])->assertRedirect(route('applicants.index', $expected));
    }

    /** @param array<string, mixed> $attributes */
    private function applicant(array $attributes = []): Applicant
    {
        return Applicant::factory()->create(array_replace([
            'name' => '元の氏名',
            'job_position_id' => JobPosition::query()->where('code', 'engineer')->firstOrFail()->id,
            'status_id' => Status::query()->where('code', 'document_screening')->firstOrFail()->id,
        ], $attributes));
    }

    private function asUser(): self
    {
        $now = now()->timestamp;

        return $this->withSession(['auth.login_at' => $now, 'auth.last_activity_at' => $now])->actingAs(User::factory()->create());
    }
}
