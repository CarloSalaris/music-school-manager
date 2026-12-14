<?php

namespace App\Enums;

/**
 * What each role may do. The single source of truth: policies check these
 * permissions, and the frontend receives them to hide what a role can't use.
 */
enum Role: string
{
    case Admin = 'admin';
    case Segreteria = 'segreteria';
    case Insegnante = 'insegnante';

    /** @return list<string> "<resource>.<action>", action: view, create, update, delete */
    public function permissions(): array
    {
        return match ($this) {
            // Only admins manage accounts: whoever can create users could grant any role
            self::Admin => [
                'students.view', 'students.create', 'students.update', 'students.delete',
                'instruments.view', 'instruments.create', 'instruments.update', 'instruments.delete',
                'users.view', 'users.create', 'users.update', 'users.delete',
            ],
            // Deleting a record erases its history: admins only
            self::Segreteria => [
                'students.view', 'students.create', 'students.update',
                'instruments.view', 'instruments.create', 'instruments.update',
            ],
            // Until teachers exist, a teacher can't be scoped to their own students
            self::Insegnante => [],
        };
    }
}
