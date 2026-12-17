<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class DemoUserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_does_nothing_when_demo_mode_is_disabled(): void
    {
        config()->set('demo.enabled', false);
        config()->set('demo.user.password', null);

        $this->seed(UserSeeder::class);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_seeder_fails_safely_when_demo_credentials_are_missing_or_invalid(): void
    {
        config()->set('demo.enabled', true);
        config()->set('demo.user.email', '  DEMO@RECRUITBASE.EXAMPLE  ');
        config()->set('demo.user.password', Str::repeat('x', 14));

        $this->expectException(ValidationException::class);

        $this->seed(UserSeeder::class);
    }

    public function test_seeder_creates_one_normalized_demo_user_idempotently(): void
    {
        $password = Str::random(24);
        config()->set('demo.enabled', true);
        config()->set('demo.user.email', '  DEMO@RECRUITBASE.EXAMPLE  ');
        config()->set('demo.user.password', $password);

        $this->seed(UserSeeder::class);
        $this->seed(UserSeeder::class);

        $user = User::query()->sole();

        $this->assertSame('デモ採用担当者', $user->name);
        $this->assertSame('demo@recruitbase.example', $user->email);
        $this->assertTrue(Hash::check($password, $user->password));
        $this->assertNotSame($password, $user->password);
    }

    public function test_seeder_does_not_overwrite_another_user_with_the_demo_email(): void
    {
        User::factory()->create([
            'name' => '別の採用担当者',
            'email' => 'demo@recruitbase.example',
        ]);
        config()->set('demo.enabled', true);
        config()->set('demo.user.email', 'demo@recruitbase.example');
        config()->set('demo.user.password', Str::random(24));

        $this->expectException(RuntimeException::class);

        $this->seed(UserSeeder::class);
    }
}
