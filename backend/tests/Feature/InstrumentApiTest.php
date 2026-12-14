<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Instrument;
use App\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstrumentApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsRole(Role::Admin);
    }

    public function test_index_filters_by_name_and_status_sorted_by_name(): void
    {
        Instrument::factory()->create(['nome' => 'Violoncello']);
        Instrument::factory()->create(['nome' => 'Violino']);
        Instrument::factory()->create(['nome' => 'Viola', 'attivo' => false]);
        Instrument::factory()->create(['nome' => 'Pianoforte']);

        $query = http_build_query([
            'filters' => [
                'search' => ['value' => 'viol', 'relative' => 'contains'],
                'attivo' => ['value' => '1', 'relative' => 'equals'],
            ],
        ]);

        $this->getJson("/api/instruments?$query")
            ->assertOk()
            ->assertJsonPath('data.*.nome', ['Violino', 'Violoncello']);
    }

    public function test_store_creates_an_active_instrument(): void
    {
        $this->postJson('/api/instruments', ['nome' => 'Arpa'])
            ->assertCreated()
            ->assertJsonPath('data.nome', 'Arpa')
            ->assertJsonPath('data.attivo', true); // DB default, not sent
    }

    public function test_the_name_is_unique(): void
    {
        Instrument::factory()->create(['nome' => 'Arpa']);

        $this->postJson('/api/instruments', ['nome' => 'Arpa'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.nome.0', 'Il valore del campo nome è già in uso.');
    }

    public function test_update_keeps_its_own_name(): void
    {
        $instrument = Instrument::factory()->create(['nome' => 'Arpa']);

        // The whole record is sent: its own name must not count as a duplicate
        $this->putJson("/api/instruments/{$instrument->id}", ['nome' => 'Arpa', 'attivo' => false])
            ->assertOk()
            ->assertJsonPath('data.attivo', false);
    }

    public function test_destroy_deletes_the_instrument(): void
    {
        $instrument = Instrument::factory()->create();

        $this->deleteJson("/api/instruments/{$instrument->id}")->assertNoContent();

        $this->assertModelMissing($instrument);
    }

    public function test_an_instrument_someone_teaches_is_not_deleted(): void
    {
        $instrument = Instrument::factory()->create();
        Teacher::factory()->create()->instruments()->attach($instrument);

        $this->deleteJson("/api/instruments/{$instrument->id}")
            ->assertConflict()
            ->assertExactJson(['error' => 'Impossibile eliminare: l\'elemento è collegato ad altri dati.']);

        $this->assertModelExists($instrument);
    }
}
