<?php

namespace Database\Factories;

use App\Models\Applicant;
use App\Models\JobPosition;
use App\Models\Status;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Applicant>
 */
class ApplicantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'name_kana' => 'テスト タロウ',
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->optional()->numerify('090-####-####'),
            'university' => fake()->optional()->company().'大学',
            'faculty' => fake()->optional()->randomElement(['工学部', '経済学部', '文学部']),
            'job_position_id' => JobPosition::factory(),
            'application_date' => fake()->dateTimeBetween('-1 year', 'now'),
            'status_id' => Status::factory(),
            'interview_date' => null,
            'notes' => fake()->optional()->text(500),
        ];
    }
}
