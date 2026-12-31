<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** An insegnante reaches their own active enrollments and those students, nothing else */
class RecordAccessTest extends TestCase
{
    use RefreshDatabase;

    private Enrollment $mine;

    private Enrollment $ended;

    private Enrollment $others;

    protected function setUp(): void
    {
        parent::setUp();

        $teacher = Teacher::factory()->create();
        $this->mine = Enrollment::factory()->create(['teacher_id' => $teacher->id]);
        $this->ended = Enrollment::factory()->create(['teacher_id' => $teacher->id, 'attivo' => false]);
        $this->others = Enrollment::factory()->create(); // another teacher's

        $this->actingAs(User::factory()->create([
            'role' => Role::Insegnante,
            'teacher_id' => $teacher->id,
        ]));
    }

    public function test_lists_dashboard_and_lookups_hold_only_their_students(): void
    {
        $this->getJson('/api/students')->assertOk()->assertJsonPath('data.*.id', [$this->mine->student_id]);
        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('data.teaching.students', 1);
        $this->getJson('/api/lookups?names[]=students')
            ->assertOk()
            ->assertJsonPath('data.students.*.value', [$this->mine->student_id]);
    }

    public function test_they_read_their_students_contacts_and_nobody_elses(): void
    {
        $this->getJson("/api/students/{$this->mine->student_id}")
            ->assertOk()
            ->assertJsonStructure(['data' => ['referente_telefono', 'referente_email']]);

        // Missing, not forbidden: an id doesn't reveal that the record exists
        $this->getJson("/api/students/{$this->ended->student_id}")->assertNotFound();
        $this->getJson("/api/students/{$this->others->student_id}")->assertNotFound();
    }

    public function test_they_never_receive_a_students_documents_or_address(): void
    {
        // Where the student is in each response: list, record, enrollment list, enrollment
        $responses = [
            'data.0' => $this->getJson('/api/students'),
            'data' => $this->getJson("/api/students/{$this->mine->student_id}"),
            'data.0.student' => $this->getJson('/api/enrollments'),
            'data.student' => $this->getJson("/api/enrollments/{$this->mine->id}"),
        ];

        foreach ($responses as $path => $response) {
            $response->assertOk()->assertJsonPath("$path.id", $this->mine->student_id);
            foreach (Student::PRIVATE_FIELDS as $field) {
                $response->assertJsonMissingPath("$path.$field");
            }
        }
    }

    public function test_they_reach_only_their_active_enrollments(): void
    {
        $this->getJson('/api/enrollments')->assertOk()->assertJsonPath('data.*.id', [$this->mine->id]);

        $this->getJson("/api/enrollments/{$this->ended->id}")->assertNotFound();
        $this->getJson("/api/enrollments/{$this->others->id}")->assertNotFound();
    }

    public function test_a_shared_students_other_enrollments_stay_hidden(): void
    {
        Enrollment::factory()->create(['student_id' => $this->mine->student_id]); // with another teacher

        $this->getJson('/api/enrollments?'.http_build_query(['filters' => [
            'student' => ['value' => $this->mine->student_id, 'relative' => 'equals'],
        ]]))->assertOk()->assertJsonPath('data.*.id', [$this->mine->id]);
    }

    public function test_an_account_without_a_teacher_record_reaches_nothing(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Insegnante]));

        $this->getJson('/api/students')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/enrollments')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_the_office_still_reaches_everything(): void
    {
        $this->actingAsRole(Role::Segreteria);

        $this->getJson('/api/students')->assertOk()->assertJsonCount(Student::count(), 'data');
        $this->getJson('/api/enrollments')->assertOk()->assertJsonCount(3, 'data');
        $this->getJson("/api/students/{$this->mine->student_id}")
            ->assertOk()
            ->assertJsonStructure(['data' => Student::PRIVATE_FIELDS]);
        $this->getJson("/api/enrollments/{$this->mine->id}")
            ->assertOk()
            ->assertJsonStructure(['data' => ['student' => Student::PRIVATE_FIELDS]]);
    }
}
