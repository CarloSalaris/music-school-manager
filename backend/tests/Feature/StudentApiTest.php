<?php

namespace Tests\Feature;

use App\Enums\Role;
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

    public function test_stats_counts_all_and_active_students(): void
    {
        Student::factory()->count(2)->create(['attivo' => true]);
        Student::factory()->create(['attivo' => false]);

        $this->getJson('/api/students/stats')
            ->assertOk()
            ->assertExactJson(['data' => ['total' => 3, 'active' => 2]]);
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
