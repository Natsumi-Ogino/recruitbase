<?php

namespace Database\Seeders;

use App\Models\Status;
use Illuminate\Database\Seeder;

class StatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $statuses = [
            ['code' => 'document_screening', 'name' => '書類選考中', 'sort_order' => 1],
            ['code' => 'interview_scheduling', 'name' => '面接調整中', 'sort_order' => 2],
            ['code' => 'interview_scheduled', 'name' => '面接予定', 'sort_order' => 3],
            ['code' => 'interviewed', 'name' => '面接済', 'sort_order' => 4],
            ['code' => 'offered', 'name' => '内定', 'sort_order' => 5],
            ['code' => 'withdrawn', 'name' => '辞退', 'sort_order' => 6],
            ['code' => 'rejected', 'name' => '不採用', 'sort_order' => 7],
        ];

        foreach ($statuses as $status) {
            Status::query()->updateOrCreate(['code' => $status['code']], $status);
        }
    }
}
