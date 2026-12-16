<?php

namespace Database\Seeders;

use App\Models\JobPosition;
use Illuminate\Database\Seeder;

class JobPositionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $jobPositions = [
            ['code' => 'engineer', 'name' => 'エンジニア', 'sort_order' => 1],
            ['code' => 'designer', 'name' => 'デザイナー', 'sort_order' => 2],
            ['code' => 'sales', 'name' => '営業', 'sort_order' => 3],
            ['code' => 'marketing', 'name' => 'マーケティング', 'sort_order' => 4],
            ['code' => 'customer_support', 'name' => 'カスタマーサポート', 'sort_order' => 5],
            ['code' => 'general_clerical', 'name' => '一般事務', 'sort_order' => 6],
            ['code' => 'human_resources_general_affairs', 'name' => '人事・総務', 'sort_order' => 7],
        ];

        foreach ($jobPositions as $jobPosition) {
            JobPosition::query()->updateOrCreate(['code' => $jobPosition['code']], $jobPosition);
        }
    }
}
