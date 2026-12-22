<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\JobPosition;
use App\Models\Status;
use App\Models\User;
use Database\Seeders\JobPositionSeeder;
use Database\Seeders\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ApplicantIndexTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([StatusSeeder::class, JobPositionSeeder::class]);
    }

    public function test_guest_cannot_view_applicant_pages(): void
    {
        $applicant = $this->createApplicant();

        $this->get('/applicants')->assertRedirect('/login');
        $this->get("/applicants/{$applicant->id}")->assertRedirect('/login');
    }

    public function test_index_is_ordered_by_latest_application_date_and_paginated_by_fifteen(): void
    {
        Applicant::factory()->count(16)->sequence(fn ($sequence) => [
            'application_date' => today()->subDays($sequence->index),
            'status_id' => $this->defaultStatus()->id,
            'job_position_id' => $this->jobPosition()->id,
        ])->create();

        $response = $this->getAsAuthenticatedUser('/applicants');

        $response->assertOk()
            ->assertSee('前へ')
            ->assertSee('次へ')
            ->assertSee('aria-current="page"', false)
            ->assertDontSee('Previous')
            ->assertViewHas('applicants', function ($applicants): bool {
                return $applicants->count() === 15
                    && $applicants->total() === 16
                    && $applicants->first()->application_date->equalTo(today());
            });
    }

    public function test_name_job_position_and_status_filters_can_be_combined(): void
    {
        $engineer = JobPosition::query()->where('code', 'engineer')->firstOrFail();
        $sales = JobPosition::query()->where('code', 'sales')->firstOrFail();
        $offered = Status::query()->where('code', 'offered')->firstOrFail();
        $rejected = Status::query()->where('code', 'rejected')->firstOrFail();
        $match = Applicant::factory()->create(['name' => '山田 花子', 'job_position_id' => $engineer->id, 'status_id' => $offered->id]);
        Applicant::factory()->create(['name' => '山田 太郎', 'job_position_id' => $sales->id, 'status_id' => $offered->id]);
        Applicant::factory()->create(['name' => '山田 次郎', 'job_position_id' => $engineer->id, 'status_id' => $rejected->id]);

        $response = $this->getAsAuthenticatedUser('/applicants?name=%E5%B1%B1%E7%94%B0&job_position=engineer&status=offered');

        $response->assertOk()->assertSee($match->name)->assertDontSee('山田 太郎')->assertDontSee('山田 次郎');
    }

    public function test_unknown_or_invalid_query_is_not_used_and_redirects_to_clean_index(): void
    {
        $this->getAsAuthenticatedUser('/applicants?sort=deleted_at_desc')->assertRedirect('/applicants');
        $this->getAsAuthenticatedUser('/applicants?redirect=https%3A%2F%2Fexample.com')->assertRedirect('/applicants');
        $this->getAsAuthenticatedUser('/applicants?page=0')->assertRedirect('/applicants');
    }

    public function test_interview_date_sort_follows_the_four_confirmed_groups(): void
    {
        $scheduled = Status::query()->where('code', 'interview_scheduled')->firstOrFail();
        $offered = Status::query()->where('code', 'offered')->firstOrFail();
        $attributes = ['job_position_id' => $this->jobPosition()->id, 'application_date' => today()->subMonth()];

        $past = Applicant::factory()->create([...$attributes, 'name' => '過去面接', 'status_id' => $scheduled->id, 'interview_date' => today()->subDay()]);
        $future = Applicant::factory()->create([...$attributes, 'name' => '今後面接', 'status_id' => $scheduled->id, 'interview_date' => today()->addDay()]);
        $other = Applicant::factory()->create([...$attributes, 'name' => '他状態', 'status_id' => $offered->id, 'interview_date' => today()->addWeek()]);
        $none = Applicant::factory()->create([...$attributes, 'name' => '日付なし', 'status_id' => $offered->id, 'interview_date' => null]);

        $this->getAsAuthenticatedUser('/applicants?sort=interview_date_asc')
            ->assertOk()
            ->assertSee('面接対応の優先順')
            ->assertSee('期限を過ぎた面接予定、今後の面接予定、その他の日付登録済み、未登録の順に表示します。')
            ->assertViewHas('applicants', fn ($applicants): bool => $applicants->pluck('id')->all() === [$past->id, $future->id, $other->id, $none->id]);
    }

    public function test_soft_deleted_applicant_is_excluded_and_returns_not_found(): void
    {
        $applicant = $this->createApplicant();
        $applicant->delete();

        $this->getAsAuthenticatedUser('/applicants')->assertOk()->assertDontSee($applicant->name);
        $this->getAsAuthenticatedUser("/applicants/{$applicant->id}")->assertNotFound();
    }

    public function test_page_above_last_page_redirects_to_last_existing_page(): void
    {
        Applicant::factory()->count(16)->create(['status_id' => $this->defaultStatus()->id, 'job_position_id' => $this->jobPosition()->id]);

        $this->getAsAuthenticatedUser('/applicants?page=99')->assertRedirect('/applicants?page=2');
    }

    public function test_detail_escapes_applicant_content(): void
    {
        $applicant = $this->createApplicant(['name' => '<script>alert(1)</script>']);

        $this->getAsAuthenticatedUser("/applicants/{$applicant->id}")
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_validated_index_conditions_are_preserved_through_detail_page(): void
    {
        $applicant = $this->createApplicant(['name' => '山田 花子']);
        $query = 'name=%E5%B1%B1%E7%94%B0&job_position=engineer&status=document_screening&sort=interview_date_asc&page=2';

        $this->getAsAuthenticatedUser("/applicants/{$applicant->id}?{$query}")
            ->assertOk()
            ->assertViewHas('indexParameters', [
                'name' => '山田',
                'job_position' => 'engineer',
                'status' => 'document_screening',
                'sort' => 'interview_date_asc',
                'page' => 2,
            ]);
    }

    public function test_invalid_detail_return_conditions_redirect_to_clean_index(): void
    {
        $applicant = $this->createApplicant();

        $this->getAsAuthenticatedUser("/applicants/{$applicant->id}?return_to=https%3A%2F%2Fexample.com")
            ->assertRedirect('/applicants');
    }

    /** @param array<string, mixed> $attributes */
    private function createApplicant(array $attributes = []): Applicant
    {
        return Applicant::factory()->create(array_merge([
            'status_id' => $this->defaultStatus()->id,
            'job_position_id' => $this->jobPosition()->id,
        ], $attributes));
    }

    private function getAsAuthenticatedUser(string $uri): TestResponse
    {
        $now = now()->timestamp;

        return $this->withSession(['auth.login_at' => $now, 'auth.last_activity_at' => $now])
            ->actingAs(User::factory()->create())
            ->get($uri);
    }

    private function defaultStatus(): Status
    {
        return Status::query()->where('code', 'document_screening')->firstOrFail();
    }

    private function jobPosition(): JobPosition
    {
        return JobPosition::query()->where('code', 'engineer')->firstOrFail();
    }
}
