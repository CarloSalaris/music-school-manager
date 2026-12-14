<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Account management: admins only */
class UserApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        // Fixed name and email: a random one could match the search tests below
        $this->admin = User::factory()->create([
            'name' => 'Admin Demo',
            'email' => 'admin@scuola.test',
            'role' => Role::Admin,
        ]);
        $this->actingAs($this->admin);
    }

    public function test_index_lists_users_and_filters_by_role_and_search(): void
    {
        User::factory()->create(['name' => 'Giulia Neri', 'role' => Role::Insegnante]);
        User::factory()->create(['name' => 'Marco Neri', 'role' => Role::Segreteria]);

        $this->getJson('/api/users?filters[search][value]=neri&filters[search][relative]=contains')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/users?filters[role][value]=segreteria&filters[role][relative]=equals')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Marco Neri');
    }

    public function test_store_creates_the_user_with_a_hashed_password_and_never_returns_it(): void
    {
        $this->postJson('/api/users', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.role', 'segreteria')
            ->assertJsonMissingPath('data.password');

        $user = User::firstWhere('email', 'anna@scuola.test');
        $this->assertSame(Role::Segreteria, $user->role);
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    public function test_store_rejects_invalid_data_with_italian_messages(): void
    {
        User::factory()->create(['email' => 'anna@scuola.test']);

        $this->postJson('/api/users', [
            'email' => 'anna@scuola.test',
            'role' => 'superuser',
            'password' => 'corta',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'name' => 'Il campo nome è obbligatorio.',
                'email' => 'Il valore del campo email è già in uso.',
                'role' => 'Il valore selezionato per ruolo non è valido.',
                'password' => 'Il campo password deve contenere almeno 8 caratteri.',
            ]);
    }

    public function test_a_new_user_needs_a_password(): void
    {
        $this->postJson('/api/users', [...$this->payload(), 'password' => null])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password' => 'Il campo password è obbligatorio.']);
    }

    public function test_update_without_a_password_keeps_the_current_one(): void
    {
        $user = User::factory()->create([
            'email' => 'anna@scuola.test',
            'password' => 'vecchiapassword',
        ]);

        // The email is the user's own: it must not clash with itself
        $this->putJson("/api/users/{$user->id}", [...$this->payload(), 'name' => 'Anna Neri', 'password' => null])
            ->assertOk()
            ->assertJsonPath('data.name', 'Anna Neri');

        $this->assertTrue(Hash::check('vecchiapassword', $user->fresh()->password));
    }

    public function test_update_with_a_password_replaces_it(): void
    {
        $user = User::factory()->create(['password' => 'vecchiapassword']);

        // An admin sets someone else's password without knowing the old one
        $this->putJson("/api/users/{$user->id}", [
            ...$this->payload(),
            'email' => $user->email,
            'password' => 'nuovapassword',
            'password_confirmation' => 'nuovapassword',
        ])
            ->assertOk();

        $this->assertTrue(Hash::check('nuovapassword', $user->fresh()->password));
    }

    public function test_the_password_must_be_typed_twice(): void
    {
        $this->postJson('/api/users', [...$this->payload(), 'password_confirmation' => 'altra'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password' => 'La conferma del campo password non corrisponde.']);
    }

    public function test_an_admin_cannot_change_their_own_role(): void
    {
        $payload = [
            'name' => 'Nuovo Nome',
            'email' => $this->admin->email,
            'role' => 'admin',
        ];

        // Keeping the role while editing the rest is fine
        $this->putJson("/api/users/{$this->admin->id}", $payload)->assertOk();

        $this->putJson("/api/users/{$this->admin->id}", [...$payload, 'role' => 'segreteria'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role' => 'Non puoi cambiare il tuo ruolo.']);
        $this->assertSame(Role::Admin, $this->admin->fresh()->role);
    }

    public function test_an_admin_can_change_another_users_role(): void
    {
        $user = User::factory()->create(['role' => Role::Insegnante]);

        $this->putJson("/api/users/{$user->id}", [...$this->payload(), 'email' => $user->email, 'role' => 'admin'])
            ->assertOk();

        $this->assertSame(Role::Admin, $user->fresh()->role);
    }

    public function test_an_insegnante_account_is_linked_to_one_teacher_record(): void
    {
        $teacher = Teacher::factory()->create();
        $insegnante = [...$this->payload(), 'role' => 'insegnante', 'teacher_id' => $teacher->id];

        $this->postJson('/api/users', $insegnante)
            ->assertCreated()
            ->assertJsonPath('data.teacher_id', $teacher->id);

        // One account per teacher record
        $this->postJson('/api/users', [...$insegnante, 'email' => 'altro@scuola.test'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['teacher_id' => 'Questa scheda insegnante è già collegata a un altro account.']);

        // Only an insegnante account has one
        $this->postJson('/api/users', [...$insegnante, 'email' => 'terzo@scuola.test', 'role' => 'segreteria'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['teacher_id' => 'Solo un account insegnante ha una scheda insegnante.']);
    }

    public function test_destroy_deletes_another_user_but_never_the_signed_in_one(): void
    {
        $other = User::factory()->create();

        $this->deleteJson("/api/users/{$other->id}")->assertNoContent();
        $this->assertModelMissing($other);

        $this->deleteJson("/api/users/{$this->admin->id}")->assertForbidden();
        $this->assertModelExists($this->admin);
    }

    public function test_only_admins_reach_user_management(): void
    {
        $user = User::factory()->create();

        foreach ([Role::Segreteria, Role::Insegnante] as $role) {
            $this->actingAsRole($role);

            $this->getJson('/api/users')->assertForbidden();
            $this->getJson("/api/users/{$user->id}")->assertForbidden();
            $this->postJson('/api/users', $this->payload())->assertForbidden();
            $this->putJson("/api/users/{$user->id}", $this->payload())->assertForbidden();
            $this->deleteJson("/api/users/{$user->id}")->assertForbidden();
        }
    }

    private function payload(): array
    {
        return [
            'name' => 'Anna Verdi',
            'email' => 'anna@scuola.test',
            'role' => 'segreteria',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];
    }
}
