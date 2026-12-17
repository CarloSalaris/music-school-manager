<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class StudentApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsRole(Role::Admin);
    }

    public function test_index_returns_one_page_and_its_pagination(): void
    {
        Student::factory()->count(3)->create();

        $this->list(['limit' => 2])
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('pagination', [
                'total' => 3,
                'per_page' => 2,
                'current_page' => 1,
                'last_page' => 2,
            ]);
    }

    public function test_show_returns_the_student_with_derived_fields(): void
    {
        $this->travelTo('2026-06-01');
        $student = Student::factory()->create(['data_nascita' => '2012-03-04']);

        $this->show($student->id)
            ->assertOk()
            ->assertJsonPath('data.id', $student->id)
            ->assertJsonPath('data.data_nascita', '2012-03-04')
            ->assertJsonPath('data.is_minorenne', true);
    }

    public function test_a_missing_student_is_not_found_in_the_error_shape_the_frontend_reads(): void
    {
        $error = ['error' => 'Elemento non trovato.'];

        $this->show(999)->assertNotFound()->assertExactJson($error);
        $this->update(999, ['nome' => 'Anna', 'cognome' => 'Verdi'])->assertNotFound()->assertExactJson($error);
        $this->destroy(999)->assertNotFound()->assertExactJson($error);
        // JSON even when the client doesn't ask for it
        $this->get('/api/students/999')->assertNotFound()->assertExactJson($error);
    }

    public function test_store_creates_the_student(): void
    {
        $this->store([
            'nome' => 'Giulia',
            'cognome' => 'Verdi',
        ])
            ->assertCreated()
            ->assertJsonPath('data.nome', 'Giulia')
            ->assertJsonPath('data.attivo', true); // DB default, not sent

        $this->assertDatabaseHas('students', ['cognome' => 'Verdi']);
    }

    public function test_store_rejects_invalid_data_with_italian_messages(): void
    {
        $this->store([
            'cognome' => 'Verdi',
            'data_nascita' => '04/03/2012',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.nome.0', 'Il campo nome è obbligatorio.')
            ->assertJsonPath('errors.data_nascita.0', 'Il campo data di nascita non contiene una data valida.');

        $this->assertDatabaseCount('students', 0);
    }

    public function test_contacting_the_referente_needs_their_phone_or_email(): void
    {
        $student = [
            'nome' => 'Luca',
            'cognome' => 'Verdi',
            'referente_nome' => 'Maria',
            'referente_relazione' => 'madre',
            'contatto_referente' => true,
        ];

        $this->store($student)
            ->assertUnprocessable()
            ->assertJsonPath('errors.referente_telefono.0', 'Per contattare il referente serve il suo telefono o la sua email.');

        $this->store([...$student, 'referente_email' => 'maria.verdi@example.org'])
            ->assertCreated()
            ->assertJsonPath('data.contatto_referente', true)
            ->assertJsonPath('data.referente_relazione', 'madre');

        // Not contacted: a referente without contacts is fine
        $this->store([...$student, 'contatto_referente' => false])->assertCreated();
    }

    public function test_update_saves_the_changes(): void
    {
        $student = Student::factory()->create();

        $this->update($student->id, [
            'nome' => $student->nome,
            'cognome' => 'Neri',
        ])
            ->assertOk()
            ->assertJsonPath('data.cognome', 'Neri');

        $this->assertSame('Neri', $student->fresh()->cognome);
    }

    public function test_destroy_deletes_the_student(): void
    {
        $student = Student::factory()->create();

        $this->destroy($student->id)->assertNoContent();

        $this->assertModelMissing($student);
    }

    public function test_filters_by_active_enrollment(): void
    {
        $enrolled = Enrollment::factory()->create()->student;
        $ended = Enrollment::factory()->create(['attivo' => false])->student;
        $never = Student::factory()->create();

        $filter = fn (string $value) => $this->list([
            'filters' => ['iscrizione_attiva' => ['value' => $value, 'relative' => 'equals']],
        ])->assertOk()->json('data.*.id');

        $this->assertSame([$enrolled->id], $filter('1'));
        // An ended enrollment counts as none
        $this->assertEqualsCanonicalizing([$ended->id, $never->id], $filter('0'));
    }

    private function list(array $query = []): TestResponse
    {
        return $this->getJson('/api/students?'.http_build_query($query));
    }

    private function show(int $id): TestResponse
    {
        return $this->getJson("/api/students/$id");
    }

    private function store(array $data): TestResponse
    {
        return $this->postJson('/api/students', $data);
    }

    private function update(int $id, array $data): TestResponse
    {
        return $this->putJson("/api/students/$id", $data);
    }

    private function destroy(int $id): TestResponse
    {
        return $this->deleteJson("/api/students/$id");
    }
}
