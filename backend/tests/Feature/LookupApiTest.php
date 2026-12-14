<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Instrument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LookupApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_the_requested_lookups(): void
    {
        $this->actingAsRole(Role::Admin);
        $violino = Instrument::factory()->create(['nome' => 'Violino']);
        $arpa = Instrument::factory()->create(['nome' => 'Arpa', 'attivo' => false]);

        $this->getJson('/api/lookups?'.http_build_query(['names' => ['instruments', 'roles']]))
            ->assertOk()
            ->assertExactJson(['data' => [
                // Sorted by name; an inactive one is listed but disabled
                'instruments' => [
                    ['value' => $arpa->id, 'label' => 'Arpa', 'disabled' => true],
                    ['value' => $violino->id, 'label' => 'Violino', 'disabled' => false],
                ],
                'roles' => [
                    ['value' => 'admin', 'label' => 'Admin'],
                    ['value' => 'segreteria', 'label' => 'Segreteria'],
                    ['value' => 'insegnante', 'label' => 'Insegnante'],
                ],
            ]]);
    }

    public function test_a_lookup_needs_the_permission_to_view_its_records(): void
    {
        // Insegnante may not view instruments
        $this->actingAsRole(Role::Insegnante);

        $this->getJson('/api/lookups?names[]=instruments')->assertForbidden();
        $this->getJson('/api/lookups?names[]=roles&names[]=instruments')->assertForbidden();
    }

    public function test_roles_are_readable_by_every_role(): void
    {
        // Everyone's own account form shows their role
        $this->actingAsRole(Role::Insegnante);

        $this->getJson('/api/lookups?names[]=roles')->assertOk()->assertJsonCount(3, 'data.roles');
    }

    public function test_an_unknown_lookup_is_rejected(): void
    {
        $this->actingAsRole(Role::Admin);

        $this->getJson('/api/lookups?names[]=passwords')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['names.0']);
    }

    public function test_guests_get_nothing(): void
    {
        $this->getJson('/api/lookups?names[]=instruments')->assertUnauthorized();
    }
}
