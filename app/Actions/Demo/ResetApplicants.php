<?php

namespace App\Actions\Demo;

use App\Models\Applicant;
use Database\Seeders\ApplicantSeeder;
use Illuminate\Support\Facades\DB;

class ResetApplicants
{
    public function __construct(private ApplicantSeeder $applicantSeeder) {}

    /** @return array{deleted_count: int, created_count: int} */
    public function handle(): array
    {
        return DB::transaction(function (): array {
            $deletedCount = Applicant::withTrashed()->forceDelete();

            $this->applicantSeeder->run();

            return [
                'deleted_count' => $deletedCount,
                'created_count' => Applicant::query()->count(),
            ];
        });
    }
}
