<?php

namespace Tests\Feature;

use App\Console\Commands\ResetDemoApplicants;
use App\Models\Applicant;
use App\Models\JobPosition;
use App\Models\Status;
use App\Models\User;
use Database\Seeders\ApplicantSeeder;
use Database\Seeders\JobPositionSeeder;
use Database\Seeders\StatusSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Isolatable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\TestCase;

class DemoApplicantResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_refuses_to_run_when_demo_mode_is_disabled(): void
    {
        config()->set('demo.enabled', false);
        $this->seed([StatusSeeder::class, JobPositionSeeder::class]);
        $applicant = $this->createApplicant();

        $this->artisan('demo:reset-applicants')
            ->expectsOutput('Demo mode is disabled. No applicant data was changed.')
            ->assertFailed();

        $this->assertDatabaseHas('applicants', ['id' => $applicant->id]);
    }

    public function test_command_resets_only_applicants_and_logs_counts_without_personal_data(): void
    {
        config()->set('demo.enabled', true);
        $this->seed([StatusSeeder::class, JobPositionSeeder::class]);
        $user = User::factory()->create();
        $extraApplicant = $this->createApplicant([
            'name' => '削除対象の応募者',
            'email' => 'temporary-applicant@example.com',
        ]);
        $this->createApplicant()->delete();
        $statusCount = Status::query()->count();
        $jobPositionCount = JobPosition::query()->count();
        Log::spy();

        $this->artisan('demo:reset-applicants')
            ->expectsOutput('Demo applicants reset successfully: 2 deleted, 21 created.')
            ->assertSuccessful();

        $this->assertDatabaseCount('applicants', 21);
        $this->assertDatabaseMissing('applicants', ['id' => $extraApplicant->id]);
        $this->assertDatabaseHas('users', ['id' => $user->id]);
        $this->assertSame($statusCount, Status::query()->count());
        $this->assertSame($jobPositionCount, JobPosition::query()->count());
        $this->assertSame(21, Applicant::query()->where('email', 'like', '%@recruitbase.example')->count());
        Log::shouldHaveReceived('info')->once()->withArgs(function (string $message, array $context): bool {
            return $message === 'Demo applicant reset completed.'
                && $context['deleted_count'] === 2
                && $context['created_count'] === 21
                && ! str_contains(json_encode($context, JSON_THROW_ON_ERROR), 'temporary-applicant@example.com');
        });
    }

    public function test_command_rolls_back_all_applicant_changes_when_reseeding_fails(): void
    {
        config()->set('demo.enabled', true);
        $this->seed([StatusSeeder::class, JobPositionSeeder::class]);
        $applicant = $this->createApplicant([
            'email' => 'preserved-applicant@example.com',
        ]);
        $failingSeeder = $this->mock(ApplicantSeeder::class);
        $failingSeeder->shouldReceive('run')->once()->andThrow(new RuntimeException('Intentional test failure.'));
        Log::spy();

        $this->artisan('demo:reset-applicants')
            ->expectsOutput('Demo applicant reset failed. No applicant data was changed.')
            ->assertFailed();

        $this->assertDatabaseHas('applicants', [
            'id' => $applicant->id,
            'email' => 'preserved-applicant@example.com',
        ]);
        Log::shouldHaveReceived('error')->once()->withArgs(function (string $message, array $context): bool {
            return $message === 'Demo applicant reset failed.'
                && $context['error_type'] === RuntimeException::class
                && ! array_key_exists('exception', $context);
        });
    }

    public function test_command_is_isolatable_and_schedule_runs_daily_at_four_in_tokyo(): void
    {
        $this->assertInstanceOf(Isolatable::class, app(ResetDemoApplicants::class));

        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event): bool => str_contains($event->command ?? '', 'demo:reset-applicants'));

        $this->assertNotNull($event);
        $this->assertSame('0 4 * * *', $event->expression);
        $this->assertSame('Asia/Tokyo', $event->timezone);
        $this->assertTrue($event->withoutOverlapping);
        $this->assertSame(60, $event->expiresAt);
    }

    /** @param array<string, mixed> $attributes */
    private function createApplicant(array $attributes = []): Applicant
    {
        return Applicant::factory()->create([
            'job_position_id' => JobPosition::query()->value('id'),
            'status_id' => Status::query()->value('id'),
            ...$attributes,
        ]);
    }
}
