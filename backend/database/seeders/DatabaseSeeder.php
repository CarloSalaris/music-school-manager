<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Fixed seed: every `migrate:fresh --seed` creates the same people, so
        // the demo and its screenshots are reproducible. Faker seeds PHP's
        // global mt_rand, so it applies to every factory below as well.
        fake()->seed(2026);

        $this->call([
            StudentSeeder::class,
            InstrumentSeeder::class,
            TeacherSeeder::class,
            EnrollmentSeeder::class,
        ]);

        // Demo accounts have a known password: never in production, where the
        // first admin comes from `php artisan app:create-admin`
        if (! app()->isProduction()) {
            $this->call(UserSeeder::class);
        }
    }
}
