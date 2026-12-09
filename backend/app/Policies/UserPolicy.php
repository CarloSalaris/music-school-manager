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

    /** Nobody deletes their own account: it could leave the school without an admin */
    public function delete(User $user, Model $record): bool
    {
        return parent::delete($user, $record) && $user->isNot($record);
    }
}
