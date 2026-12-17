<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Every user edits their own account through the same API as the admin's
 * user management (name, email, password), and nothing else.
 */
class OwnAccountTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create([
            'role' => Role::Insegnante,
            'password' => 'passwordattuale',
        ]);
        $this->actingAs($this->user);
    }

    /** What the user form sends: the record as loaded, plus the changes */
    private function save(array $changes = [])
    {
        return $this->putJson("/api/users/{$this->user->id}", [
            ...$this->user->only(['name', 'email']),
            'role' => $this->user->role->value,
            ...$changes,
        ]);
    }

    public function test_a_user_reads_and_edits_their_own_account_but_nobody_elses(): void
    {
        $other = User::factory()->create();

        $this->getJson("/api/users/{$this->user->id}")
            ->assertOk()
            ->assertJsonPath('data.email', $this->user->email)
            ->assertJsonMissingPath('data.password');

        $this->save(['name' => 'Nome Nuovo'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Nome Nuovo');

        $this->getJson("/api/users/{$other->id}")->assertForbidden();
        $this->putJson("/api/users/{$other->id}", ['name' => 'X', 'email' => $other->email, 'role' => 'admin'])
            ->assertForbidden();
        $this->getJson('/api/users')->assertForbidden();
        $this->postJson('/api/users', [])->assertForbidden();
        $this->deleteJson("/api/users/{$this->user->id}")->assertForbidden();
    }

    public function test_editing_the_name_asks_for_no_password_and_keeps_the_rest(): void
    {
        $this->save(['name' => 'Nome Nuovo'])->assertOk();

        $user = $this->user->fresh();
        $this->assertSame('Nome Nuovo', $user->name);
        $this->assertSame(Role::Insegnante, $user->role);
        $this->assertTrue(Hash::check('passwordattuale', $user->password));
    }

    public function test_the_form_always_sends_the_password_fields_empty_when_unused(): void
    {
        $this->save([
            'name' => 'Nome Nuovo',
            'password' => '',
            'password_confirmation' => '',
            'current_password' => '',
        ])->assertOk();

        $this->assertTrue(Hash::check('passwordattuale', $this->user->fresh()->password));

        // The proof is still demanded when the email changes, even if sent empty
        $this->save(['email' => 'nuova@scuola.test', 'current_password' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password' => 'Il campo password attuale è obbligatorio.']);
    }

    public function test_nobody_promotes_themselves(): void
    {
        $this->save(['role' => 'admin'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role' => 'Non puoi cambiare il tuo ruolo.']);

        $this->assertSame(Role::Insegnante, $this->user->fresh()->role);
    }

    public function test_nobody_moves_or_drops_their_own_teacher_record(): void
    {
        // The link decides which students a teacher sees
        [$own, $other] = Teacher::factory()->count(2)->create();
        $this->user->update(['teacher_id' => $own->id]);

        $this->save(['teacher_id' => $other->id])->assertOk();
        $this->save(['teacher_id' => null])->assertOk();

        $this->assertSame($own->id, $this->user->fresh()->teacher_id);
    }

    public function test_an_admin_links_their_own_account_to_the_record_they_teach_with(): void
    {
        // A school's only admin may teach: nobody else could link them
        $this->user->update(['role' => Role::Admin]);
        $teacher = Teacher::factory()->create();

        $this->save(['teacher_id' => $teacher->id])->assertOk();
        $this->assertSame($teacher->id, $this->user->fresh()->teacher_id);

        $this->save(['teacher_id' => null])->assertOk();
        $this->assertNull($this->user->fresh()->teacher_id);
    }

    public function test_changing_the_email_needs_the_current_password_and_a_free_address(): void
    {
        $other = User::factory()->create();

        $this->save(['email' => 'nuova@scuola.test'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password' => 'Il campo password attuale è obbligatorio.']);

        $this->save(['email' => 'nuova@scuola.test', 'current_password' => 'sbagliata'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password' => 'La password non è corretta.']);

        $this->save(['email' => $other->email, 'current_password' => 'passwordattuale'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'Il valore del campo email è già in uso.']);

        $this->assertNotSame('nuova@scuola.test', $this->user->fresh()->email);

        $this->save(['email' => 'nuova@scuola.test', 'current_password' => 'passwordattuale'])
            ->assertOk()
            ->assertJsonPath('data.email', 'nuova@scuola.test')
            // The proof is never saved nor sent back
            ->assertJsonMissingPath('data.current_password');
    }

    public function test_a_user_changes_their_own_password(): void
    {
        $this->save([
            'current_password' => 'passwordattuale',
            'password' => 'passwordnuova',
            'password_confirmation' => 'passwordnuova',
        ])->assertOk();

        $this->assertTrue(Hash::check('passwordnuova', $this->user->fresh()->password));
    }

    public function test_the_signed_in_user_carries_the_new_password_after_changing_it(): void
    {
        $this->save([
            'current_password' => 'passwordattuale',
            'password' => 'passwordnuova',
            'password_confirmation' => 'passwordnuova',
        ])->assertOk();

        // Not fresh(): this is the instance the session holds. AuthenticateSession
        // stores its password hash after the response; the old one would sign the
        // owner out on their next request (the other devices are signed out).
        $this->assertTrue(Hash::check('passwordnuova', $this->user->password));
    }

    public function test_changing_the_password_needs_the_current_one_and_a_real_change(): void
    {
        $new = ['password' => 'passwordnuova', 'password_confirmation' => 'passwordnuova'];

        $this->save($new)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password' => 'Il campo password attuale è obbligatorio.']);

        $this->save([...$new, 'current_password' => 'sbagliata'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password' => 'La password non è corretta.']);

        $this->save([
            'current_password' => 'passwordattuale',
            'password' => 'passwordattuale',
            'password_confirmation' => 'passwordattuale',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password' => 'Il campo password deve essere diverso da password attuale.']);

        $this->save([...$new, 'current_password' => 'passwordattuale', 'password_confirmation' => 'altra'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password' => 'La conferma del campo password non corrisponde.']);

        $this->assertTrue(Hash::check('passwordattuale', $this->user->fresh()->password));
    }

    public function test_guessing_the_current_password_is_rate_limited_for_the_owner_only(): void
    {
        foreach (range(1, 5) as $_) {
            $this->save(['email' => 'nuova@scuola.test', 'current_password' => 'sbagliata'])
                ->assertUnprocessable();
        }
        $this->save(['email' => 'nuova@scuola.test', 'current_password' => 'sbagliata'])
            ->assertTooManyRequests();

        // An admin editing other people isn't capped
        $this->actingAsRole(Role::Admin);
        $other = User::factory()->create(['role' => Role::Insegnante]);

        foreach (range(1, 7) as $_) {
            $this->putJson("/api/users/{$other->id}", [
                'name' => 'Nome',
                'email' => $other->email,
                'role' => 'insegnante',
            ])->assertOk();
        }
    }
}
