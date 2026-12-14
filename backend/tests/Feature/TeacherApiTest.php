<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Instrument;
use App\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsRole(Role::Admin);
    }

    public function test_store_saves_the_teacher_with_their_instruments(): void
    {
        $piano = Instrument::factory()->create(['nome' => 'Pianoforte']);
        $canto = Instrument::factory()->create(['nome' => 'Canto']);

        $response = $this->postJson('/api/teachers', [
            'nome' => 'Anna',
            'cognome' => 'Verdi',
            'instrument_ids' => [$piano->id, $canto->id],
        ])->assertCreated();

        // Same shape as show: ids for the form, names (sorted) for the list
        $response
            ->assertJsonPath('data.attivo', true)
            ->assertJsonPath('data.instrument_ids', [$canto->id, $piano->id])
            ->assertJsonPath('data.instruments.*.nome', ['Canto', 'Pianoforte'])
            ->assertJsonMissingPath('data.instruments.0.pivot');
    }

    public function test_update_replaces_the_instruments(): void
    {
        [$old, $new] = Instrument::factory()->count(2)->create();
        $teacher = Teacher::factory()->create();
        $teacher->instruments()->attach($old);

        $this->putJson("/api/teachers/{$teacher->id}", [
            'nome' => $teacher->nome,
            'cognome' => $teacher->cognome,
            'instrument_ids' => [$new->id],
        ])
            ->assertOk()
            ->assertJsonPath('data.instrument_ids', [$new->id]);

        $this->assertSame([$new->id], $teacher->instruments()->pluck('instruments.id')->all());
    }

    public function test_update_without_instruments_keeps_them(): void
    {
        $instrument = Instrument::factory()->create();
        $teacher = Teacher::factory()->create();
        $teacher->instruments()->attach($instrument);

        $this->putJson("/api/teachers/{$teacher->id}", [
            'nome' => $teacher->nome,
            'cognome' => 'Neri',
        ])
            ->assertOk()
            ->assertJsonPath('data.instrument_ids', [$instrument->id]);
    }

    public function test_an_unknown_instrument_is_rejected(): void
    {
        $this->postJson('/api/teachers', [
            'nome' => 'Anna',
            'cognome' => 'Verdi',
            'instrument_ids' => [999],
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors', ['instrument_ids.0' => ['Il valore selezionato per strumento non esiste.']]);

        $this->assertDatabaseCount('teachers', 0);
    }

    public function test_index_filters_by_instrument(): void
    {
        $chitarra = Instrument::factory()->create();
        Teacher::factory()->create(['cognome' => 'Bianchi'])->instruments()->attach($chitarra);
        Teacher::factory()->create(['cognome' => 'Rossi']);

        $query = http_build_query([
            'filters' => ['instrument' => ['value' => $chitarra->id, 'relative' => 'equals']],
        ]);

        $this->getJson("/api/teachers?$query")
            ->assertOk()
            ->assertJsonPath('data.*.cognome', ['Bianchi']);
    }

    public function test_destroy_deletes_the_teacher_and_their_instrument_links(): void
    {
        $instrument = Instrument::factory()->create();
        $teacher = Teacher::factory()->create();
        $teacher->instruments()->attach($instrument);

        $this->deleteJson("/api/teachers/{$teacher->id}")->assertNoContent();

        $this->assertModelMissing($teacher);
        $this->assertDatabaseCount('instrument_teacher', 0);
        $this->assertModelExists($instrument);
    }
}
