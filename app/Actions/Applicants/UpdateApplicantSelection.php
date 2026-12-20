<?php

namespace App\Actions\Applicants;

use App\Exceptions\ApplicantVersionConflictException;
use App\Models\Applicant;
use Illuminate\Database\Query\Expression;

class UpdateApplicantSelection
{
    public function handle(Applicant $applicant, int $statusId, ?string $interviewDate, int $lockVersion): void
    {
        $updated = Applicant::query()->whereKey($applicant->getKey())->where('lock_version', $lockVersion)->update([
            'status_id' => $statusId,
            'interview_date' => $interviewDate,
            'lock_version' => new Expression('lock_version + 1'),
            'updated_at' => now(),
        ]);

        if ($updated !== 1) {
            throw new ApplicantVersionConflictException($applicant->getKey());
        }
    }
}
