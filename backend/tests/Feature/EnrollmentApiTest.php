<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Enrollment;
use App\Models\Instrument;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnrollmentApiTest extends TestCase
{
    use RefreshDatabase;

    private Student $student;

    private Instrument $piano;

    private Teacher $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsRole(Role::Admin);

        $this->student = Student::factory()->create(['nome' => 'Anna', 'cognome' => 'Verdi']);
        $this->piano = Instrument::factory()->create(['nome' => 'Pianoforte']);
        $this->teacher = Teacher::factory()->create(['nome' => 'Marco', 'cognome' => 'Neri']);
        $this->teacher->instruments()->attach($this->piano);
    }

    public function test_store_enrolls_the_student_and_answers_with_the_names(): void
    {
        $this->postJson('/api/enrollments', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.attivo', true)
            ->assertJsonPath('data.data_inizio', '2026-09-15')
            ->assertJsonPath('data.student.cognome', 'Verdi')
            ->assertJsonPath('data.instrument.nome', 'Pianoforte')
            ->assertJsonPath('data.teacher.cognome', 'Neri');
    }

    public function test_the_teacher_must_teach_the_instrument(): void
    {
        $canto = Instrument::factory()->create();

        $this->postJson('/api/enrollments', $this->payload(['instrument_id' => $canto->id]))
            ->assertUnprocessable()
            ->assertJsonPath('errors', ['teacher_id' => ['L\'insegnante non insegna questo strumento.']]);
    }

    public function test_one_active_enrollment_per_student_and_instrument(): void
    {
        $this->postJson('/api/enrollments', $this->payload())->assertCreated();

        $this->postJson('/api/enrollments', $this->payload())
            ->assertUnprocessable()
            ->assertJsonPath('errors', ['instrument_id' => ['L\'allievo ha già un\'iscrizione attiva per questo strumento.']]);

        // An ended one is history: it doesn't count
        $this->postJson('/api/enrollments', $this->payload(['attivo' => false]))->assertCreated();
    }

    public function test_update_keeps_its_own_active_enrollment(): void
    {
        $enrollment = Enrollment::factory()->create([
            'student_id' => $this->student->id,
            'instrument_id' => $this->piano->id,
            'teacher_id' => $this->teacher->id,
        ]);

        $this->putJson("/api/enrollments/{$enrollment->id}", $this->payload(['note' => 'Esame a giugno']))
            ->assertOk()
            ->assertJsonPath('data.note', 'Esame a giugno');
    }

    public function test_index_filters_by_student_and_teacher(): void
    {
        Enrollment::factory()->create([
            'student_id' => $this->student->id,
            'instrument_id' => $this->piano->id,
            'teacher_id' => $this->teacher->id,
        ]);
        Enrollment::factory()->create(); // another student, instrument and teacher

        $this->getJson('/api/enrollments?'.http_build_query(['filters' => [
            'search' => ['value' => 'verdi', 'relative' => 'contains'],
        ]]))->assertOk()->assertJsonPath('data.*.student.nome', ['Anna']);

        $this->getJson('/api/enrollments?'.http_build_query(['filters' => [
            'student' => ['value' => $this->student->id, 'relative' => 'equals'],
        ]]))->assertOk()->assertJsonPath('data.*.student.nome', ['Anna']);

        $this->getJson('/api/enrollments?'.http_build_query(['filters' => [
            'teacher' => ['value' => $this->teacher->id, 'relative' => 'equals'],
        ]]))->assertOk()->assertJsonPath('data.*.teacher.cognome', ['Neri']);
    }

    public function test_index_sorts_by_the_names_of_student_instrument_and_teacher(): void
    {
        $verdi = Enrollment::factory()->create([
            'student_id' => $this->student->id,
            'instrument_id' => $this->piano->id,
            'teacher_id' => $this->teacher->id,
        ]);
        $arpa = Instrument::factory()->create(['nome' => 'Arpa']);
        $alberti = Teacher::factory()->create(['nome' => 'Bruno', 'cognome' => 'Alberti']);
        $alberti->instruments()->attach($arpa);
        $bianchi = Enrollment::factory()->create([
            'student_id' => Student::factory()->create(['nome' => 'Zoe', 'cognome' => 'Bianchi']),
            'instrument_id' => $arpa->id,
            'teacher_id' => $alberti->id,
        ]);

        $ids = fn (string $sort, string $direction) => $this->getJson('/api/enrollments?'.http_build_query([
            'sort' => $sort,
            'direction' => $direction,
        ]))->assertOk()->json('data.*.id');

        $this->assertSame([$bianchi->id, $verdi->id], $ids('student_id', 'ASC'));
        $this->assertSame([$verdi->id, $bianchi->id], $ids('student_id', 'DESC'));
        $this->assertSame([$bianchi->id, $verdi->id], $ids('instrument', 'ASC'));
        $this->assertSame([$verdi->id, $bianchi->id], $ids('teacher', 'DESC'));
    }

    public function test_sorting_by_student_keeps_each_students_enrollments_together(): void
    {
        // Two students with the same name, enrolled in turn
        $first = Student::factory()->create(['nome' => 'Mario', 'cognome' => 'Rossi']);
        $second = Student::factory()->create(['nome' => 'Mario', 'cognome' => 'Rossi']);
        $a = Enrollment::factory()->create(['student_id' => $first->id]);
        $b = Enrollment::factory()->create(['student_id' => $second->id]);
        $c = Enrollment::factory()->create(['student_id' => $first->id]);

        $ids = $this->getJson('/api/enrollments?'.http_build_query([
            'sort' => 'student_id',
            'filters' => ['search' => ['value' => 'rossi', 'relative' => 'contains']],
        ]))->assertOk()->json('data.*.id');

        $this->assertSame([$a->id, $c->id, $b->id], $ids);
    }

    public function test_a_student_with_enrollments_is_not_deleted(): void
    {
        Enrollment::factory()->create(['student_id' => $this->student->id]);

        $this->deleteJson("/api/students/{$this->student->id}")->assertConflict();

        $this->assertModelExists($this->student);
    }

    public function test_destroy_deletes_the_enrollment(): void
    {
        $enrollment = Enrollment::factory()->create();

        $this->deleteJson("/api/enrollments/{$enrollment->id}")->assertNoContent();

        $this->assertModelMissing($enrollment);
    }

    private function payload(array $changes = []): array
    {
        return [
            'student_id' => $this->student->id,
            'instrument_id' => $this->piano->id,
            'teacher_id' => $this->teacher->id,
            'data_inizio' => '2026-09-15',
            'attivo' => true,
            ...$changes,
        ];
    }
}
