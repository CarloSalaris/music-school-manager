<?php

namespace App\Policies;

class StudentPolicy extends ResourcePolicy
{
    protected function resource(): string
    {
        return 'students';
    }
}
