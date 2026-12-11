<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Instrument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** What each role may do with instruments (Role::permissions, through InstrumentPolicy) */
class InstrumentPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_segreteria_manages_instruments_but_cannot_delete_them(): void
    {
        $instrument = Instrument::factory()->create();
        $this->actingAsRole(Role::Segreteria);

        $this->getJson('/api/instruments')->assertOk();
        $this->getJson("/api/instruments/{$instrument->id}")->assertOk();
        $this->postJson('/api/instruments', ['nome' => 'Arpa'])->assertCreated();
        $this->putJson("/api/instruments/{$instrument->id}", ['nome' => 'Liuto'])->assertOk();

        $this->deleteJson("/api/instruments/{$instrument->id}")->assertForbidden();
        $this->assertModelExists($instrument);
    }

    public function test_insegnante_cannot_reach_instruments(): void
    {
        $instrument = Instrument::factory()->create();
        $this->actingAsRole(Role::Insegnante);

        $this->getJson('/api/instruments')->assertForbidden();
        $this->getJson("/api/instruments/{$instrument->id}")->assertForbidden();
        $this->postJson('/api/instruments', ['nome' => 'Arpa'])->assertForbidden();
        $this->putJson("/api/instruments/{$instrument->id}", ['nome' => 'Liuto'])->assertForbidden();
        $this->deleteJson("/api/instruments/{$instrument->id}")->assertForbidden();
    }
}
