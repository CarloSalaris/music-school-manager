<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\CrudController;
use App\Http\Requests\UserRequest;
use App\Models\User;

class UserController extends CrudController
{
    protected function model(): string
    {
        return User::class;
    }

    protected function formRequest(): string
    {
        return UserRequest::class;
    }

    protected function defaultSort(): string
    {
        return 'name';
    }

    protected function filterable(): array
    {
        return [
            'search' => ['columns' => ['name', 'email'], 'relative' => 'contains'],
            'role' => ['columns' => ['role'], 'relative' => 'equals'],
        ];
    }

    protected function sortable(): array
    {
        return ['name', 'email', 'role'];
    }
}
