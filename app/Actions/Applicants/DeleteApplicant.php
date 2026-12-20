<?php

namespace App\Actions\Applicants;

use App\Exceptions\ApplicantVersionConflictException;
use App\Models\Applicant;
use Illuminate\Database\Query\Expression;

class DeleteApplicant
{
    public function handle(Applicant $applicant, int $lockVersion): void
    {
        $deleted = Applicant::query()->whereKey($applicant->getKey())->where('lock_version', $lockVersion)->update([
            'lock_version' => new Expression('lock_version + 1'),
            'deleted_at' => now(),
            'updated_at' => now(),
        ]);

        if ($deleted !== 1) {
            throw new ApplicantVersionConflictException($applicant->getKey());
        }
    }
}
