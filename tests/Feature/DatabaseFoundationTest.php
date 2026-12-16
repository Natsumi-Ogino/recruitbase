<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\JobPosition;
use App\Models\Status;
use Database\Seeders\JobPositionSeeder;
use Database\Seeders\StatusSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_schema_matches_the_confirmed_design(): void
    {
        $this->assertTrue(Schema::hasColumns('users', [
            'id', 'name', 'email', 'password', 'created_at', 'updated_at',
        ]));
        $this->assertFalse(Schema::hasColumn('users', 'email_verified_at'));
        $this->assertFalse(Schema::hasColumn('users', 'remember_token'));
        $this->assertFalse(Schema::hasTable('password_reset_tokens'));

        $this->assertTrue(Schema::hasColumns('statuses', [
            'id', 'code', 'name', 'sort_order', 'created_at', 'updated_at',
        ]));
        $this->assertTrue(Schema::hasColumns('job_positions', [
            'id', 'code', 'name', 'sort_order', 'created_at', 'updated_at',
        ]));
        $this->assertTrue(Schema::hasColumns('applicants', [
            'id', 'name', 'name_kana', 'email', 'phone', 'university', 'faculty',
            'job_position_id', 'application_date', 'status_id', 'interview_date',
            'notes', 'lock_version', 'created_at', 'updated_at', 'deleted_at',
        ]));
    }

    public function test_master_seeders_create_confirmed_records_idempotently(): void
    {
        $this->seed([StatusSeeder::class, JobPositionSeeder::class]);
        $this->seed([StatusSeeder::class, JobPositionSeeder::class]);

        $this->assertSame(7, Status::query()->count());
        $this->assertSame(7, JobPosition::query()->count());
        $this->assertSame(
            ['document_screening', 'interview_scheduling', 'interview_scheduled', 'interviewed', 'offered', 'withdrawn', 'rejected'],
            Status::query()->orderBy('sort_order')->pluck('code')->all(),
        );
        $this->assertSame(
            ['engineer', 'designer', 'sales', 'marketing', 'customer_support', 'general_clerical', 'human_resources_general_affairs'],
            JobPosition::query()->orderBy('sort_order')->pluck('code')->all(),
        );
    }

    public function test_applicant_relations_and_casts_are_available(): void
    {
        $applicant = Applicant::factory()->create();

        $this->assertTrue($applicant->status->is($applicant->status()->firstOrFail()));
        $this->assertTrue($applicant->jobPosition->is($applicant->jobPosition()->firstOrFail()));
        $this->assertTrue($applicant->status->applicants->contains($applicant));
        $this->assertTrue($applicant->jobPosition->applicants->contains($applicant));
        $this->assertInstanceOf(Carbon::class, $applicant->application_date);
        $this->assertSame(0, $applicant->refresh()->lock_version);
    }

    public function test_master_unique_constraints_are_enforced(): void
    {
        foreach (['code', 'name', 'sort_order'] as $column) {
            $status = Status::factory()->create();

            try {
                Status::factory()->create([$column => $status->{$column}]);
                $this->fail("The statuses.{$column} unique constraint was not enforced.");
            } catch (QueryException) {
                $this->assertDatabaseHas('statuses', ['id' => $status->id]);
            }

            $jobPosition = JobPosition::factory()->create();

            try {
                JobPosition::factory()->create([$column => $jobPosition->{$column}]);
                $this->fail("The job_positions.{$column} unique constraint was not enforced.");
            } catch (QueryException) {
                $this->assertDatabaseHas('job_positions', ['id' => $jobPosition->id]);
            }
        }
    }

    public function test_applicant_rejects_nonexistent_foreign_keys(): void
    {
        foreach (['status_id', 'job_position_id'] as $column) {
            try {
                Applicant::factory()->create([$column => PHP_INT_MAX]);
                $this->fail("The applicants.{$column} foreign key constraint was not enforced.");
            } catch (QueryException) {
                $this->assertDatabaseMissing('applicants', [$column => PHP_INT_MAX]);
            }
        }
    }

    public function test_soft_deleted_applicant_is_excluded_and_email_stays_unique(): void
    {
        $applicant = Applicant::factory()->create();
        $email = $applicant->email;

        $applicant->delete();

        $this->assertNull(Applicant::query()->find($applicant->id));
        $this->assertNotNull(Applicant::withTrashed()->find($applicant->id));

        $this->expectException(QueryException::class);

        Applicant::factory()->create(['email' => $email]);
    }

    public function test_referenced_master_records_cannot_be_deleted(): void
    {
        $applicant = Applicant::factory()->create();

        try {
            $applicant->status->delete();
            $this->fail('A referenced status was deleted.');
        } catch (QueryException) {
            $this->assertDatabaseHas('statuses', ['id' => $applicant->status_id]);
        }

        $this->expectException(QueryException::class);

        $applicant->jobPosition->delete();
    }
}
