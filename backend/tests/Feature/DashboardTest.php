<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Enrollment;
use App\Models\Instrument;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** GET /api/dashboard: each role gets only the sections it may read */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private Teacher $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-06-01');

        $this->teacher = Teacher::factory()->create();
        $piano = Instrument::factory()->create(['nome' => 'Pianoforte']);
        $chitarra = Instrument::factory()->create(['nome' => 'Chitarra']);
        $this->teacher->instruments()->attach([$piano->id, $chitarra->id]);

        // The teacher's: Anna studies both instruments, Luca piano only
        $anna = $this->student('1990-01-01');
        $luca = $this->student('2012-01-01', ['contatto_referente' => true]);
        $this->enroll($anna, $piano);
        $this->enroll($anna, $chitarra);
        $this->enroll($luca, $piano);
        // Ended: no longer the teacher's student, and enrolled in nothing
        $this->enroll($this->student('1980-01-01'), $piano, ['attivo' => false]);

        // Another teacher's student, a minor whose contacts are their own
        Enrollment::factory()->create([
            'student_id' => $this->student('2014-01-01', ['contatto_referente' => false]),
        ]);
        $this->student('2000-01-01', ['attivo' => false]);
    }

    public function test_the_office_gets_the_school_and_the_checks(): void
    {
        $this->actingAsRole(Role::Segreteria);

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertExactJson(['data' => [
                'school' => [
                    'students' => ['active' => 4, 'inactive' => 1],
                    'enrollments' => ['active' => 4],
                    'teachers' => ['active' => 2],
                ],
                'checks' => [
                    // The student of the ended enrollment
                    'students_without_enrollment' => 1,
                    'minors_without_referente' => 1,
                ],
            ]]);
    }

    public function test_an_insegnante_gets_only_their_teaching(): void
    {
        $this->actingAs(User::factory()->create([
            'role' => Role::Insegnante,
            'teacher_id' => $this->teacher->id,
        ]));

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertExactJson(['data' => [
                'teaching' => [
                    'linked' => true,
                    'teacher_id' => $this->teacher->id,
                    'students' => 2,
                    // By name: Chitarra first
                    'instruments' => [
                        ['id' => $this->instrument('Chitarra'), 'nome' => 'Chitarra', 'students' => 1],
                        ['id' => $this->instrument('Pianoforte'), 'nome' => 'Pianoforte', 'students' => 2],
                    ],
                ],
            ]]);
    }

    public function test_an_insegnante_not_linked_yet_is_told_so(): void
    {
        $this->actingAsRole(Role::Insegnante);

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertExactJson(['data' => ['teaching' => ['linked' => false]]]);
    }

    public function test_an_admin_who_teaches_gets_all_three(): void
    {
        $this->actingAs(User::factory()->create([
            'role' => Role::Admin,
            'teacher_id' => $this->teacher->id,
        ]));

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('data.school.students.active', 4)
            ->assertJsonPath('data.checks.minors_without_referente', 1)
            ->assertJsonPath('data.teaching.students', 2);

        // An admin who doesn't teach has no teaching section at all
        $this->actingAsRole(Role::Admin);
        $this->getJson('/api/dashboard')->assertOk()->assertJsonMissingPath('data.teaching');
    }

    private function student(string $dataNascita, array $attributes = []): Student
    {
        return Student::factory()->create([
            'data_nascita' => $dataNascita,
            'attivo' => true,
            ...$attributes,
        ]);
    }

    private function enroll(Student $student, Instrument $instrument, array $attributes = []): void
    {
        Enrollment::factory()->create([
            'student_id' => $student->id,
            'instrument_id' => $instrument->id,
            'teacher_id' => $this->teacher->id,
            ...$attributes,
        ]);
    }

    private function instrument(string $nome): int
    {
        return Instrument::where('nome', $nome)->value('id');
    }
}
