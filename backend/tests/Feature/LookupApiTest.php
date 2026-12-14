<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Instrument;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LookupApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_the_requested_lookups(): void
    {
        $this->actingAsRole(Role::Admin);
        $violino = Instrument::factory()->create(['nome' => 'Violino']);
        $arpa = Instrument::factory()->create(['nome' => 'Arpa', 'attivo' => false]);

        $this->getJson('/api/lookups?'.http_build_query(['names' => ['instruments', 'roles']]))
            ->assertOk()
            ->assertExactJson(['data' => [
                // Sorted by name; an inactive one is listed but disabled
                'instruments' => [
                    ['value' => $arpa->id, 'label' => 'Arpa', 'disabled' => true],
                    ['value' => $violino->id, 'label' => 'Violino', 'disabled' => false],
                ],
                'roles' => [
                    ['value' => 'admin', 'label' => 'Admin'],
                    ['value' => 'segreteria', 'label' => 'Segreteria'],
                    ['value' => 'insegnante', 'label' => 'Insegnante'],
                ],
            ]]);
    }

    public function test_people_are_listed_by_surname_with_the_teachers_instruments(): void
    {
        $this->actingAsRole(Role::Admin);
        $student = Student::factory()->create(['nome' => 'Anna', 'cognome' => 'Verdi', 'attivo' => false]);
        $teacher = Teacher::factory()->create(['nome' => 'Marco', 'cognome' => 'Neri']);
        $piano = Instrument::factory()->create();
        $teacher->instruments()->attach($piano);

        $this->getJson('/api/lookups?'.http_build_query(['names' => ['students', 'teachers']]))
            ->assertOk()
            ->assertExactJson(['data' => [
                'students' => [['value' => $student->id, 'label' => 'Verdi Anna', 'disabled' => true]],
                // The instruments let a form offer only the teachers of the chosen one
                'teachers' => [[
                    'value' => $teacher->id,
                    'label' => 'Neri Marco',
                    'disabled' => false,
                    'instrument_ids' => [$piano->id],
                ]],
            ]]);
    }

    public function test_names_and_roles_are_readable_by_every_role(): void
    {
        // A teacher's read-only forms and filters show instruments and teachers,
        // and everyone's own account form shows their role
        $this->actingAsRole(Role::Insegnante);
        Instrument::factory()->create();
        Teacher::factory()->create();

        $this->getJson('/api/lookups?names[]=roles&names[]=instruments&names[]=teachers')
            ->assertOk()
            ->assertJsonCount(3, 'data.roles')
            ->assertJsonCount(1, 'data.instruments')
            ->assertJsonCount(1, 'data.teachers');
    }

    public function test_an_unknown_lookup_is_rejected(): void
    {
        $this->actingAsRole(Role::Admin);

        $this->getJson('/api/lookups?names[]=passwords')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['names.0']);
    }

    public function test_guests_get_nothing(): void
    {
        $this->getJson('/api/lookups?names[]=instruments')->assertUnauthorized();
    }
}
