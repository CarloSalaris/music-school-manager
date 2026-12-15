<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** HandlesListQuery, exercised through the students list (dates: the enrollments list). */
class ListQueryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsRole(Role::Admin);
    }

    public function test_contains_requires_every_word_to_match_a_column(): void
    {
        $mario = $this->student('Mario', 'Rossi');
        $this->student('Maria', 'Rossini');
        $this->student('Luca', 'Bianchi');

        $response = $this->list(['search' => $this->filter('mario ross', 'contains')]);

        $this->assertSame([$mario->id], $this->ids($response));
    }

    public function test_contains_matches_like_wildcards_literally(): void
    {
        $this->student('Mario', 'Rossi');

        $response = $this->list(['search' => $this->filter('%', 'contains')]);

        $this->assertSame([], $this->ids($response));
    }

    public function test_equals_filters_a_boolean_column(): void
    {
        $this->student('Mario', 'Rossi', ['attivo' => true]);
        $inactive = $this->student('Luca', 'Bianchi', ['attivo' => false]);

        $response = $this->list(['attivo' => $this->filter('0', 'equals')]);

        $this->assertSame([$inactive->id], $this->ids($response));
    }

    public function test_between_accepts_an_open_ended_range(): void
    {
        $older = Enrollment::factory()->create(['data_inizio' => '2024-09-01']);
        $newer = Enrollment::factory()->create(['data_inizio' => '2025-09-01']);

        $until = $this->list(['data_inizio' => $this->filter([null, '2025-08-31'], 'between')], [], 'enrollments');
        $from = $this->list(['data_inizio' => $this->filter(['2025-09-01', null], 'between')], [], 'enrollments');

        $this->assertSame([$older->id], $this->ids($until));
        $this->assertSame([$newer->id], $this->ids($from));
    }

    public function test_range_includes_both_ends(): void
    {
        $this->travelTo('2026-06-01');
        $eight = $this->student('Anna', 'A', ['data_nascita' => '2018-06-01']); // 8 today
        $twelve = $this->student('Bruno', 'B', ['data_nascita' => '2013-06-02']); // 12, 13 tomorrow
        $this->student('Carla', 'C', ['data_nascita' => '2013-06-01']); // 13 today
        $this->student('Dario', 'D', ['data_nascita' => '2018-06-02']); // 7, 8 tomorrow

        $response = $this->list(['eta' => $this->filter(['8', '12'], 'range')]);

        $this->assertEqualsCanonicalizing([$eight->id, $twelve->id], $this->ids($response));
    }

    public function test_range_accepts_an_open_end_and_skips_unknown_ages(): void
    {
        $this->travelTo('2026-06-01');
        $child = $this->student('Anna', 'A', ['data_nascita' => '2018-06-01']);
        $adult = $this->student('Bruno', 'B', ['data_nascita' => '1990-01-01']);
        $this->student('Carla', 'C', ['data_nascita' => null]);

        $upTo = $this->list(['eta' => $this->filter([null, '17'], 'range')]);
        $from = $this->list(['eta' => $this->filter(['18', null], 'range')]);

        $this->assertSame([$child->id], $this->ids($upTo));
        $this->assertSame([$adult->id], $this->ids($from));
    }

    public function test_derived_filter_uses_the_model_scope(): void
    {
        $this->travelTo('2026-06-01');
        $minor = $this->student('Luca', 'Bianchi', ['data_nascita' => '2010-01-01']);
        $adult = $this->student('Mario', 'Rossi', ['data_nascita' => '1990-01-01']);
        $this->student('Anna', 'Verdi', ['data_nascita' => null]);

        $minors = $this->list(['is_minorenne' => $this->filter('1', 'equals')]);
        $adults = $this->list(['is_minorenne' => $this->filter('0', 'equals')]);

        $this->assertSame([$minor->id], $this->ids($minors));
        $this->assertSame([$adult->id], $this->ids($adults));
    }

    public function test_rejects_filters_it_does_not_support(): void
    {
        $this->list(['codice_fiscale' => $this->filter('X', 'equals')])
            ->assertJsonValidationErrors(['filters.codice_fiscale' => 'Filtro non supportato.']);

        $this->list(['attivo' => $this->filter('1', 'contains')])
            ->assertJsonValidationErrors(['filters.attivo' => 'Filtro non supportato.']);
    }

    public function test_rejects_malformed_values(): void
    {
        $this->list(['data_inizio' => $this->filter(['2020-13-45', null], 'between')], [], 'enrollments')
            ->assertJsonValidationErrors(['filters.data_inizio' => 'Valore del filtro non valido.']);

        $this->list(['data_inizio' => $this->filter('2020-01-01', 'between')], [], 'enrollments')
            ->assertJsonValidationErrors('filters.data_inizio');

        foreach ([['-1', null], ['8.5', null], [null, 'dieci'], [null, '1000'], '12'] as $range) {
            $this->list(['eta' => $this->filter($range, 'range')])
                ->assertJsonValidationErrors('filters.eta');
        }

        $this->list(['is_minorenne' => $this->filter('forse', 'equals')])
            ->assertJsonValidationErrors('filters.is_minorenne');

        $this->list('tutti')->assertJsonValidationErrors('filters');
    }

    public function test_sorts_by_a_whitelisted_column(): void
    {
        $anna = $this->student('Anna', 'Verdi');
        $zoe = $this->student('Zoe', 'Bianchi');

        $response = $this->list([], ['sort' => 'nome', 'direction' => 'DESC']);

        $this->assertSame([$zoe->id, $anna->id], $this->ids($response));
    }

    public function test_sorts_by_age_with_unknown_ages_last(): void
    {
        $child = $this->student('Anna', 'A', ['data_nascita' => today()->subYears(8)]);
        $adult = $this->student('Bruno', 'B', ['data_nascita' => today()->subYears(40)]);
        $unknown = $this->student('Carla', 'C', ['data_nascita' => null]);

        $youngest = $this->list([], ['sort' => 'eta']);
        $oldest = $this->list([], ['sort' => 'eta', 'direction' => 'DESC']);

        $this->assertSame([$child->id, $adult->id, $unknown->id], $this->ids($youngest));
        $this->assertSame([$adult->id, $child->id, $unknown->id], $this->ids($oldest));
        $youngest->assertJsonPath('data.0.eta', 8);
    }

    public function test_unknown_sort_falls_back_to_the_default(): void
    {
        $verdi = $this->student('Anna', 'Verdi', ['codice_fiscale' => 'AAA']);
        $bianchi = $this->student('Zoe', 'Bianchi', ['codice_fiscale' => 'ZZZ']);

        $response = $this->list([], ['sort' => 'codice_fiscale']);

        $this->assertSame([$bianchi->id, $verdi->id], $this->ids($response));
    }

    public function test_page_size_is_capped(): void
    {
        $this->list([], ['limit' => 500])->assertJsonPath('pagination.per_page', 100);
        $this->list([], ['limit' => 0])->assertJsonPath('pagination.per_page', 1);
    }

    private function student(string $nome, string $cognome, array $attributes = []): Student
    {
        return Student::factory()->create([
            'nome' => $nome,
            'cognome' => $cognome,
            ...$attributes,
        ]);
    }

    private function filter(mixed $value, string $relative): array
    {
        return [
            'value' => $value,
            'relative' => $relative,
        ];
    }

    private function list(array|string $filters, array $query = [], string $path = 'students'): TestResponse
    {
        // As the frontend sends it: a null (open end of a range) travels as ""
        if (is_array($filters)) {
            array_walk_recursive($filters, function (&$value) {
                $value ??= '';
            });
        }
        $query['filters'] = $filters;

        return $this->getJson("/api/{$path}?".http_build_query($query));
    }

    /** @return list<int> */
    private function ids(TestResponse $response): array
    {
        return $response->assertOk()->json('data.*.id');
    }
}
