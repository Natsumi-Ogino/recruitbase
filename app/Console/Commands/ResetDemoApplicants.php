<?php

namespace App\Console\Commands;

use App\Actions\Demo\ResetApplicants;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Isolatable;
use Illuminate\Support\Facades\Log;
use Throwable;

#[Signature('demo:reset-applicants')]
#[Description('Reset only the demo applicant records to their initial state')]
class ResetDemoApplicants extends Command implements Isolatable
{
    public function handle(ResetApplicants $resetApplicants): int
    {
        if (! config('demo.enabled')) {
            $this->error('Demo mode is disabled. No applicant data was changed.');

            return self::FAILURE;
        }

        try {
            $result = $resetApplicants->handle();
        } catch (Throwable $exception) {
            Log::error('Demo applicant reset failed.', [
                'executed_at' => now()->toIso8601String(),
                'error_type' => $exception::class,
            ]);
            $this->error('Demo applicant reset failed. No applicant data was changed.');

            return self::FAILURE;
        }

        Log::info('Demo applicant reset completed.', [
            'executed_at' => now()->toIso8601String(),
            ...$result,
        ]);
        $this->info(sprintf(
            'Demo applicants reset successfully: %d deleted, %d created.',
            $result['deleted_count'],
            $result['created_count'],
        ));

        return self::SUCCESS;
    }
}
