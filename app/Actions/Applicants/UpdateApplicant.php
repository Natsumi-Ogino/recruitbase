<?php

namespace App\Actions\Applicants;

use App\Exceptions\ApplicantVersionConflictException;
use App\Models\Applicant;
use Illuminate\Database\Query\Expression;

class UpdateApplicant
{
    /** @param array<string, mixed> $attributes */
    public function handle(Applicant $applicant, array $attributes, int $lockVersion): void
    {
        $updated = Applicant::query()
            ->whereKey($applicant->getKey())
            ->where('lock_version', $lockVersion)
            ->update([
                ...$attributes,
                'lock_version' => new Expression('lock_version + 1'),
                'updated_at' => now(),
            ]);

        if ($updated !== 1) {
            throw new ApplicantVersionConflictException($applicant->getKey());
        }
    }
}
