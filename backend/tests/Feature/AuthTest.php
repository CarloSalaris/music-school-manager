<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Only requests from the SPA's origin get a session (Sanctum stateful mode)
        $this->withHeader('Origin', 'http://localhost:3000');
    }

    public function test_login_returns_the_user_with_the_permissions_of_their_role(): void
    {
        User::factory()->create([
            'email' => 'segreteria@scuola.test',
            'role' => Role::Segreteria,
        ]);

        $this->postJson('/api/login', [
            'email' => 'segreteria@scuola.test',
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJsonPath('data.role', 'segreteria')
            ->assertJsonPath('data.permissions', [
                'students.view', 'students.create', 'students.update',
                'teachers.view', 'teachers.create', 'teachers.update',
                'enrollments.view', 'enrollments.create', 'enrollments.update',
                'instruments.view', 'instruments.create', 'instruments.update',
            ])
            ->assertJsonMissingPath('data.password');

        $this->assertAuthenticated();
    }

    public function test_login_rejects_wrong_credentials_with_one_italian_message(): void
    {
        User::factory()->create(['email' => 'admin@scuola.test']);

        foreach (['admin@scuola.test', 'nessuno@scuola.test'] as $email) {
            $this->postJson('/api/login', [
                'email' => $email,
                'password' => 'sbagliata',
            ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['email' => 'Credenziali non valide.']);
        }

        $this->assertGuest();
    }

    public function test_login_is_throttled_after_five_attempts_a_minute(): void
    {
        $attempt = fn () => $this->postJson('/api/login', [
            'email' => 'admin@scuola.test',
            'password' => 'sbagliata',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $attempt()->assertUnprocessable();
        }

        $attempt()
            ->assertTooManyRequests()
            ->assertJsonPath('error', 'Troppi tentativi: riprova tra un minuto.');
    }

    public function test_user_returns_the_signed_in_user(): void
    {
        $this->actingAsRole(Role::Admin)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.role', 'admin')
            ->assertJsonPath('data.permissions', Role::Admin->permissions());
    }

    public function test_logout_ends_the_session(): void
    {
        $this->actingAsRole(Role::Admin)
            ->postJson('/api/logout')
            ->assertNoContent();

        $this->assertGuest('web');
    }

    public function test_the_api_requires_a_session(): void
    {
        $this->getJson('/api/students')
            ->assertUnauthorized()
            ->assertExactJson(['error' => 'Sessione scaduta: accedi di nuovo.']);

        // JSON even without an Accept header: never a redirect to a login page
        $this->get('/api/students')
            ->assertUnauthorized()
            ->assertJsonPath('error', 'Sessione scaduta: accedi di nuovo.');
    }
}
