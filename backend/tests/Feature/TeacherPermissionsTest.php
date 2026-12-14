<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** What each role may do with teachers (Role::permissions, through TeacherPolicy) */
class TeacherPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_segreteria_manages_teachers_but_cannot_delete_them(): void
    {
        $teacher = Teacher::factory()->create();
        $this->actingAsRole(Role::Segreteria);

        $this->getJson('/api/teachers')->assertOk();
        $this->getJson("/api/teachers/{$teacher->id}")->assertOk();
        $this->postJson('/api/teachers', $this->payload())->assertCreated();
        $this->putJson("/api/teachers/{$teacher->id}", $this->payload())->assertOk();

        $this->deleteJson("/api/teachers/{$teacher->id}")->assertForbidden();
        $this->assertModelExists($teacher);
    }

    public function test_insegnante_cannot_reach_teachers_yet(): void
    {
        $teacher = Teacher::factory()->create();
        $this->actingAsRole(Role::Insegnante);

        $this->getJson('/api/teachers')->assertForbidden();
        $this->getJson("/api/teachers/{$teacher->id}")->assertForbidden();
        $this->postJson('/api/teachers', $this->payload())->assertForbidden();
        $this->putJson("/api/teachers/{$teacher->id}", $this->payload())->assertForbidden();
        $this->deleteJson("/api/teachers/{$teacher->id}")->assertForbidden();
    }

    private function payload(): array
    {
        return [
            'nome' => 'Anna',
            'cognome' => 'Verdi',
        ];
    }
}
