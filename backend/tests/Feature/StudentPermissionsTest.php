<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** What each role may do with students (Role::permissions, through StudentPolicy) */
class StudentPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_segreteria_manages_students_but_cannot_delete_them(): void
    {
        $student = Student::factory()->create();
        $this->actingAsRole(Role::Segreteria);

        $this->getJson('/api/students')->assertOk();
        $this->getJson("/api/students/{$student->id}")->assertOk();
        $this->postJson('/api/students', $this->payload())->assertCreated();
        $this->putJson("/api/students/{$student->id}", $this->payload())->assertOk();

        $this->deleteJson("/api/students/{$student->id}")
            ->assertForbidden()
            ->assertExactJson(['error' => 'Non hai i permessi per questa operazione.']);
        $this->assertModelExists($student);
    }

    public function test_insegnante_reads_their_students_but_never_writes(): void
    {
        $enrollment = Enrollment::factory()->create();
        $student = $enrollment->student;
        $this->actingAs(User::factory()->create([
            'role' => Role::Insegnante,
            'teacher_id' => $enrollment->teacher_id,
        ]));

        $this->getJson('/api/students')->assertOk();
        $this->getJson('/api/students/stats')->assertOk();
        $this->getJson("/api/students/{$student->id}")->assertOk();
        $this->postJson('/api/students', $this->payload())->assertForbidden();
        $this->putJson("/api/students/{$student->id}", $this->payload())->assertForbidden();
        $this->deleteJson("/api/students/{$student->id}")->assertForbidden();
    }

    public function test_permission_is_checked_before_validation(): void
    {
        $this->actingAsRole(Role::Insegnante);

        // An invalid payload from a role without access: 403, not 422
        $this->postJson('/api/students', [])->assertForbidden();
    }

    private function payload(): array
    {
        return [
            'nome' => 'Anna',
            'cognome' => 'Verdi',
        ];
    }
}
