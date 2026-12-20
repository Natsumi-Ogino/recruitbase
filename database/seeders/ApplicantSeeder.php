<?php

namespace Database\Seeders;

use App\Models\Applicant;
use App\Models\JobPosition;
use App\Models\Status;
use Illuminate\Database\Seeder;
use RuntimeException;

class ApplicantSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! config('demo.enabled')) {
            return;
        }

        $jobPositions = JobPosition::query()->orderBy('sort_order')->pluck('id', 'code');
        $statuses = Status::query()->orderBy('sort_order')->pluck('id', 'code');

        if ($jobPositions->count() !== 7 || $statuses->count() !== 7) {
            throw new RuntimeException('Demo applicants require all job position and status master records.');
        }

        $jobPositionCodes = $jobPositions->keys()->values();
        $statusCodes = $statuses->keys()->values();
        $kanaNumbers = ['イチ', 'ニ', 'サン', 'ヨン', 'ゴ', 'ロク', 'ナナ', 'ハチ', 'キュウ', 'ジュウ', 'ジュウイチ', 'ジュウニ', 'ジュウサン', 'ジュウヨン', 'ジュウゴ', 'ジュウロク', 'ジュウナナ', 'ジュウハチ', 'ジュウキュウ', 'ニジュウ', 'ニジュウイチ'];

        foreach (range(1, 21) as $number) {
            $index = $number - 1;
            $statusCode = $statusCodes[$index % $statusCodes->count()];
            $applicationDate = today()->subMonths($index % 12)->subDays(intdiv($index, 12));
            $interviewDate = match ($statusCode) {
                'interview_scheduled' => today()->addDays([-2, 0, 3][intdiv($index, 7)]),
                'interviewed', 'offered' => today()->subDays(($index % 5) + 1),
                default => null,
            };

            $applicant = Applicant::withTrashed()->updateOrCreate(
                ['email' => sprintf('demo-applicant-%02d@recruitbase.example', $number)],
                [
                    'name' => sprintf('デモ応募者%02d', $number),
                    'name_kana' => 'デモ オウボシャ'.$kanaNumbers[$index],
                    'phone' => null,
                    'university' => $number % 4 === 0 ? null : '架空大学'.(($index % 5) + 1),
                    'faculty' => $number % 3 === 0 ? null : ['架空工学部', '架空経済学部', '架空文学部'][$index % 3],
                    'job_position_id' => $jobPositions[$jobPositionCodes[$index % $jobPositionCodes->count()]],
                    'application_date' => $applicationDate,
                    'status_id' => $statuses[$statusCode],
                    'interview_date' => $interviewDate,
                    'notes' => $number % 2 === 0 ? null : 'ポートフォリオ確認用の架空デモデータです。',
                ],
            );

            if ($applicant->trashed()) {
                $applicant->restore();
            }
        }
    }
}
