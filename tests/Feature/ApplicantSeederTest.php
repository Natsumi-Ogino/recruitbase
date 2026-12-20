<?php

namespace Tests\Feature;

use App\Models\Applicant;
use Database\Seeders\ApplicantSeeder;
use Database\Seeders\JobPositionSeeder;
use Database\Seeders\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class ApplicantSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_does_nothing_when_demo_mode_is_disabled(): void
    {
        config()->set('demo.enabled', false);

        $this->seed(ApplicantSeeder::class);

        $this->assertDatabaseCount('applicants', 0);
    }

    public function test_seeder_fails_safely_without_complete_master_data(): void
    {
        config()->set('demo.enabled', true);
        $this->expectException(RuntimeException::class);

        $this->seed(ApplicantSeeder::class);
    }

    public function test_seeder_creates_twenty_one_safe_records_idempotently(): void
    {
        $this->prepareDemoMasters();

        $this->seed(ApplicantSeeder::class);
        $this->seed(ApplicantSeeder::class);

        $this->assertDatabaseCount('applicants', 21);
        $this->assertSame(21, Applicant::query()->where('email', 'like', '%@recruitbase.example')->count());
        $this->assertSame(21, Applicant::query()->whereNull('phone')->count());
        $this->assertSame(7, Applicant::query()->distinct()->count('status_id'));
        $this->assertSame(7, Applicant::query()->distinct()->count('job_position_id'));
    }

    public function test_seeder_restores_a_soft_deleted_initial_record(): void
    {
        $this->prepareDemoMasters();
        $this->seed(ApplicantSeeder::class);
        $applicant = Applicant::query()->where('email', 'demo-applicant-01@recruitbase.example')->firstOrFail();
        $applicant->delete();

        $this->seed(ApplicantSeeder::class);

        $this->assertNotNull(Applicant::query()->find($applicant->id));
        $this->assertDatabaseCount('applicants', 21);
    }

    private function prepareDemoMasters(): void
    {
        config()->set('demo.enabled', true);
        $this->seed([StatusSeeder::class, JobPositionSeeder::class]);

    }
}
