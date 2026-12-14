<?php

namespace App\Policies;

class InstrumentPolicy extends ResourcePolicy
{
    protected function resource(): string
    {
        return 'instruments';
    }
}
