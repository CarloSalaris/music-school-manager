<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\CrudController;
use App\Http\Requests\TeacherRequest;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class TeacherController extends CrudController
{
    protected function model(): string
    {
        return Teacher::class;
    }

    protected function formRequest(): string
    {
        return TeacherRequest::class;
    }

    protected function query(): Builder
    {
        return Teacher::query()->with('instruments');
    }

    /** @param  Teacher  $record */
    protected function save(Model $record, array $data): void
    {
        $record->fill(Arr::except($data, 'instrument_ids'))->save();

        if (array_key_exists('instrument_ids', $data)) {
            $record->instruments()->sync($data['instrument_ids']);
        }
    }

    protected function defaultSort(): string
    {
        return 'cognome';
    }

    protected function filterable(): array
    {
        return [
            'search' => ['columns' => ['nome', 'cognome'], 'relative' => 'contains'],
            'attivo' => ['columns' => ['attivo'], 'relative' => 'equals'],
            // Teachers of one instrument
            'instrument' => [
                'relative' => 'equals',
                'apply' => fn (Builder $query, $value) => $query->whereRelation('instruments', 'instruments.id', $value),
            ],
        ];
    }

    protected function sortable(): array
    {
        return ['nome', 'cognome', 'email', 'telefono', 'attivo'];
    }
}
