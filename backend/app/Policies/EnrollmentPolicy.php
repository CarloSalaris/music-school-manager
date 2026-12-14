<?php

namespace App\Policies;

class EnrollmentPolicy extends ResourcePolicy
{
    protected function resource(): string
    {
        return 'enrollments';
    }
}
