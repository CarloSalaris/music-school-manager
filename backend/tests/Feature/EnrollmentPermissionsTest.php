<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Enrollment;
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

    public function test_insegnante_cannot_reach_enrollments_yet(): void
    {
        $enrollment = Enrollment::factory()->create();
        $this->actingAsRole(Role::Insegnante);

        $this->getJson('/api/enrollments')->assertForbidden();
        $this->getJson("/api/enrollments/{$enrollment->id}")->assertForbidden();
        $this->postJson('/api/enrollments', [])->assertForbidden();
        $this->deleteJson("/api/enrollments/{$enrollment->id}")->assertForbidden();
    }
}
