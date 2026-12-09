<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * One development user per role (<role>@scuola.test, password "password").
 * Safe to rerun on an existing database: php artisan db:seed --class=UserSeeder
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Role::cases() as $role) {
            // forceFill: `role` is not mass assignable
            User::firstOrNew(['email' => "{$role->value}@scuola.test"])
                ->forceFill([
                    'name' => ucfirst($role->value).' Demo',
                    'role' => $role,
                    'password' => 'password',
                ])
                ->save();
        }
    }
}
