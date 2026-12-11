<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\CrudController;
use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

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

    public function update(string $id): JsonResponse
    {
        $response = parent::update($id);

        // The session keeps a hash of the signed-in user's password and ends
        // when it no longer matches (AuthenticateSession). After changing their
        // own password the user is reloaded so the session takes the new hash
        // and stays signed in; their other devices still hold the old one and
        // are signed out.
        if ((string) Auth::id() === $id) {
            Auth::user()->refresh();
        }

        return $response;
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
