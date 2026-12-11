<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\CrudController;
use App\Http\Requests\InstrumentRequest;
use App\Models\Instrument;

class InstrumentController extends CrudController
{
    protected function model(): string
    {
        return Instrument::class;
    }

    protected function formRequest(): string
    {
        return InstrumentRequest::class;
    }

    protected function defaultSort(): string
    {
        return 'nome';
    }

    protected function filterable(): array
    {
        return [
            'search' => ['columns' => ['nome'], 'relative' => 'contains'],
            'attivo' => ['columns' => ['attivo'], 'relative' => 'equals'],
        ];
    }

    protected function sortable(): array
    {
        return ['nome', 'attivo'];
    }
}
