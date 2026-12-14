<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Enrollment;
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
            User::firstOrNew(['email' => "{$role->value}@scuola.test"])
                ->forceFill([
                    'name' => ucfirst($role->value).' Demo',
                    'role' => $role,
                    'password' => 'password',
                    // The demo teacher sees the students of a teacher who has some (none on an empty database)
                    'teacher_id' => $role === Role::Insegnante
                        ? Enrollment::where('attivo', true)->orderBy('id')->value('teacher_id')
                        : null,
                ])
                ->save();
        }
    }
}
