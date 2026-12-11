<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The demo accounts have a known password: they must not exist in production */
class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_users_are_seeded_outside_production(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(
            ['admin', 'insegnante', 'segreteria'],
            User::orderBy('email')->get()->map(fn (User $user) => $user->role->value)->all(),
        );
    }

    public function test_demo_users_are_never_seeded_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        // Not $this->seed(): in production `db:seed` stops to ask for confirmation
        $this->app->make(DatabaseSeeder::class)->run();

        $this->assertDatabaseCount('users', 0);
    }
}
