<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\JobPosition;
use App\Models\Status;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\JobPositionSeeder;
use Database\Seeders\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-01-15 12:00:00');
        $this->seed([StatusSeeder::class, JobPositionSeeder::class]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_guest_cannot_view_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_summary_and_all_seven_status_counts_exclude_soft_deleted_applicants(): void
    {
        $document = $this->findStatus('document_screening');
        $offered = $this->findStatus('offered');
        $this->applicant(['status_id' => $document->id]);
        $this->applicant(['email' => 'offered@example.com', 'status_id' => $offered->id]);
        $deleted = $this->applicant(['email' => 'deleted@example.com', 'status_id' => $offered->id]);
        $deleted->delete();

        $this->getAsUser()->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary === [
                'total' => 2, 'documentScreening' => 1, 'upcomingInterviews' => 0, 'offered' => 1,
            ])->assertViewHas('statuses', fn ($statuses): bool => $statuses->count() === 7
                && $statuses->firstWhere('code', 'offered')->applicants_count === 1
                && $statuses->firstWhere('code', 'rejected')->applicants_count === 0);
    }

    public function test_today_separates_upcoming_interviews_from_overdue_applicants(): void
    {
        $scheduled = $this->findStatus('interview_scheduled');
        foreach ([['past@example.com', today()->subDay()], ['today@example.com', today()], ['future@example.com', today()->addDay()]] as [$email, $date]) {
            $this->applicant(['email' => $email, 'status_id' => $scheduled->id, 'interview_date' => $date]);
        }
        $this->applicant(['email' => 'other@example.com', 'status_id' => $this->findStatus('interviewed')->id, 'interview_date' => today()->addDay()]);

        $this->getAsUser()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['upcomingInterviews'] === 2)
            ->assertViewHas('overdueCount', 1)
            ->assertViewHas('upcomingInterviews', fn ($items): bool => $items->pluck('email')->all() === ['today@example.com', 'future@example.com'])
            ->assertViewHas('overdueApplicants', fn ($items): bool => $items->pluck('email')->all() === ['past@example.com']);
    }

    public function test_monthly_counts_include_zero_months_across_year_boundary_and_exclude_invalid_ranges(): void
    {
        $this->applicant(['email' => 'feb@example.com', 'application_date' => '2025-02-01']);
        $this->applicant(['email' => 'dec@example.com', 'application_date' => '2025-12-31']);
        $this->applicant(['email' => 'jan@example.com', 'application_date' => '2026-01-15']);
        $this->applicant(['email' => 'old@example.com', 'application_date' => '2025-01-31']);
        $this->applicant(['email' => 'future@example.com', 'application_date' => '2026-01-16']);
        $deleted = $this->applicant(['email' => 'deleted@example.com', 'application_date' => '2025-12-01']);
        $deleted->delete();

        $this->getAsUser()->assertViewHas('monthlyApplications', function ($months): bool {
            return $months->count() === 12
                && $months->first() === ['key' => '2025-02', 'label' => '2025年2月', 'count' => 1]
                && $months->firstWhere('key', '2025-03')['count'] === 0
                && $months->firstWhere('key', '2025-12')['count'] === 1
                && $months->last() === ['key' => '2026-01', 'label' => '2026年1月', 'count' => 1];
        });
    }

    public function test_monthly_chart_has_a_no_script_fallback_and_is_hidden_until_rendered(): void
    {
        $this->getAsUser()->assertOk()
            ->assertSee('グラフはJavaScriptが有効な場合に表示されます。月別の件数は次の表で確認できます。')
            ->assertSeeHtml('data-monthly-chart-container hidden')
            ->assertSee('月別応募者数の一覧');
    }

    /** @param array<string, mixed> $attributes */
    private function applicant(array $attributes = []): Applicant
    {
        return Applicant::factory()->create(array_replace([
            'job_position_id' => JobPosition::query()->where('code', 'engineer')->firstOrFail()->id,
            'status_id' => $this->findStatus('document_screening')->id,
            'application_date' => today(),
        ], $attributes));
    }

    private function findStatus(string $code): Status
    {
        return Status::query()->where('code', $code)->firstOrFail();
    }

    private function getAsUser(): TestResponse
    {
        $now = now()->timestamp;

        return $this->withSession(['auth.login_at' => $now, 'auth.last_activity_at' => $now])
            ->actingAs(User::factory()->create())->get('/dashboard');
    }
}
