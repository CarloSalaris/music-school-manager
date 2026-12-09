<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class UserPolicy extends ResourcePolicy
{
    protected function resource(): string
    {
        return 'users';
    }

    /**
     * Everyone sees and edits their own account (name, email, password). What
     * they can't do to it, like changing their own role, UserRequest refuses.
     */
    public function view(User $user, Model $record): bool
    {
        return $user->is($record) || parent::view($user, $record);
    }

    public function update(User $user, Model $record): bool
    {
        return $user->is($record) || parent::update($user, $record);
    }

    /** Nobody deletes their own account: it could leave the school without an admin */
    public function delete(User $user, Model $record): bool
    {
        return parent::delete($user, $record) && $user->isNot($record);
    }
}
