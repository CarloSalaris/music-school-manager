<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** The first admin of a real installation */
class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_an_admin_who_can_sign_in(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Nome', 'Anna Verdi')
            ->expectsQuestion('Email', 'anna@scuola.test')
            ->expectsQuestion('Password (almeno 8 caratteri)', 'password123')
            ->expectsOutput('Amministratore anna@scuola.test creato.')
            ->assertSuccessful();

        $admin = User::firstWhere('email', 'anna@scuola.test');
        $this->assertSame(Role::Admin, $admin->role);
        $this->assertTrue(Hash::check('password123', $admin->password));
    }

    public function test_it_rejects_a_short_password_and_a_taken_email(): void
    {
        User::factory()->create(['email' => 'anna@scuola.test']);

        $this->artisan('app:create-admin')
            ->expectsQuestion('Nome', 'Anna Verdi')
            ->expectsQuestion('Email', 'anna@scuola.test')
            ->expectsQuestion('Password (almeno 8 caratteri)', 'corta')
            ->expectsOutputToContain('Il valore del campo email è già in uso.')
            ->expectsOutputToContain('Il campo password deve contenere almeno 8 caratteri.')
            ->assertFailed();

        $this->assertDatabaseCount('users', 1);
    }
}
