<?php

namespace App\Policies;

class TeacherPolicy extends ResourcePolicy
{
    protected function resource(): string
    {
        return 'teachers';
    }
}
