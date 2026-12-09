<?php

namespace Tests;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Signs in a new user with the given role */
    protected function actingAsRole(Role $role): static
    {
        return $this->actingAs(User::factory()->create(['role' => $role]));
    }
}
