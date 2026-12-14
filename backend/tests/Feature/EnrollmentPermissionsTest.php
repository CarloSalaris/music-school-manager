<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** What each role may do with enrollments (Role::permissions, through EnrollmentPolicy) */
class EnrollmentPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_segreteria_manages_enrollments_but_cannot_delete_them(): void
    {
        $enrollment = Enrollment::factory()->create();
        $this->actingAsRole(Role::Segreteria);

        $this->getJson('/api/enrollments')->assertOk();
        $this->getJson("/api/enrollments/{$enrollment->id}")->assertOk();
        $this->putJson("/api/enrollments/{$enrollment->id}", [
            ...$enrollment->only(['student_id', 'instrument_id', 'teacher_id']),
            'data_inizio' => '2026-09-15',
        ])->assertOk();

        $this->deleteJson("/api/enrollments/{$enrollment->id}")->assertForbidden();
        $this->assertModelExists($enrollment);
    }

    public function test_insegnante_reads_their_enrollments_but_never_writes(): void
    {
        $enrollment = Enrollment::factory()->create();
        $this->actingAs(User::factory()->create([
            'role' => Role::Insegnante,
            'teacher_id' => $enrollment->teacher_id,
        ]));

        $this->getJson('/api/enrollments')->assertOk();
        $this->getJson("/api/enrollments/{$enrollment->id}")->assertOk();
        $this->postJson('/api/enrollments', [])->assertForbidden();
        $this->putJson("/api/enrollments/{$enrollment->id}", [])->assertForbidden();
        $this->deleteJson("/api/enrollments/{$enrollment->id}")->assertForbidden();
    }
}
