<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// `role` and `teacher_id` are fillable because UserController writes them,
// behind `users.*` (admins only): never mass-assign a User from any other request
#[Fillable(['name', 'email', 'password', 'role', 'teacher_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
        ];
    }

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->role->permissions(), true);
    }

    /** @return BelongsTo<Teacher, $this> The record of an insegnante account */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }
}
