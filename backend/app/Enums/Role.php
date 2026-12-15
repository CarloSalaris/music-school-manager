<?php

namespace App\Enums;

/**
 * What each role may do. The single source of truth: policies check these
 * permissions, and the frontend receives them (and the labels, as the "roles"
 * lookup) to hide what a role can't use.
 */
enum Role: string
{
    case Admin = 'admin';
    case Segreteria = 'segreteria';
    case Insegnante = 'insegnante';

    /** Name shown in the UI */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Segreteria => 'Segreteria',
            self::Insegnante => 'Insegnante',
        };
    }

    /**
     * Reaches only the students of their own active enrollments, and not
     * their private data (Enrollment::visibleTo, Student::hidePrivateFrom)
     */
    public function seesOnlyOwnStudents(): bool
    {
        return $this === self::Insegnante;
    }

    /** @return list<string> "<resource>.<action>", action: view, create, update, delete */
    public function permissions(): array
    {
        return match ($this) {
            // Only admins manage accounts: whoever can create users could grant any role
            self::Admin => [
                'students.view', 'students.create', 'students.update', 'students.delete',
                'teachers.view', 'teachers.create', 'teachers.update', 'teachers.delete',
                'enrollments.view', 'enrollments.create', 'enrollments.update', 'enrollments.delete',
                'instruments.view', 'instruments.create', 'instruments.update', 'instruments.delete',
                'users.view', 'users.create', 'users.update', 'users.delete',
            ],
            // Deleting a record erases its history: admins only
            self::Segreteria => [
                'students.view', 'students.create', 'students.update',
                'teachers.view', 'teachers.create', 'teachers.update',
                'enrollments.view', 'enrollments.create', 'enrollments.update',
                'instruments.view', 'instruments.create', 'instruments.update',
            ],
            // Read only, and scoped to their own students (seesOnlyOwnStudents)
            self::Insegnante => [
                'students.view',
                'enrollments.view',
            ],
        };
    }
}
