<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Maps the CRUD abilities to the role's permissions on one resource
 * ("students.view", ...). An entity policy declares only the resource, and
 * overrides an ability when a record needs its own check (e.g. ownership).
 */
abstract class ResourcePolicy
{
    /** Permission prefix, e.g. "students" */
    abstract protected function resource(): string;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'view');
    }

    public function view(User $user, Model $record): bool
    {
        return $this->allows($user, 'view');
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'create');
    }

    public function update(User $user, Model $record): bool
    {
        return $this->allows($user, 'update');
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->allows($user, 'delete');
    }

    private function allows(User $user, string $action): bool
    {
        return $user->hasPermission($this->resource().'.'.$action);
    }
}
