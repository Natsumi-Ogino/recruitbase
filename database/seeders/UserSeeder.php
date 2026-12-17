<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! config('demo.enabled')) {
            return;
        }

        $demoUser = config('demo.user');
        $demoUser['email'] = Str::lower(trim((string) ($demoUser['email'] ?? '')));

        $credentials = Validator::make($demoUser, [
            'name' => ['required', 'string', Rule::in(['デモ採用担当者'])],
            'email' => ['required', 'string', 'email:rfc', 'max:254', Rule::in(['demo@recruitbase.example'])],
            'password' => ['required', 'string', 'min:15', 'max:64'],
        ])->validate();

        $email = $credentials['email'];

        $existingUser = User::query()->where('email', $email)->first();

        if ($existingUser !== null && $existingUser->name !== $credentials['name']) {
            throw new RuntimeException('The demo email address is already assigned to another user.');
        }

        User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $credentials['name'],
                'password' => $credentials['password'],
            ],
        );
    }
}
