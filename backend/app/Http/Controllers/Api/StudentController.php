<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\CrudController;
use App\Http\Requests\StudentRequest;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class StudentController extends CrudController
{
    protected function model(): string
    {
        return Student::class;
    }

    protected function formRequest(): string
    {
        return StudentRequest::class;
    }

    /** A record the user may not reach is missing for them (404), in the list, the stats and by id */
    protected function query(): Builder
    {
        return Student::query()->visibleTo(request()->user());
    }

    /** @param  Student  $record */
    protected function present(Model $record): Model
    {
        return $record->hidePrivateFrom(request()->user());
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
            'is_minorenne' => [
                'relative' => 'equals',
                'apply' => fn (Builder $query, $value) => $query->minorenne(
                    $this->booleanValue($value, 'is_minorenne'),
                ),
            ],
            // Derived from data_nascita: [min, max] years, ends included
            'eta' => [
                'relative' => 'range',
                'apply' => fn (Builder $query, array $range) => $query->etaTra(...$range),
            ],
        ];
    }

    protected function sortable(): array
    {
        // Not email and telefono: the list may show the referente's instead
        return [
            'nome',
            'cognome',
            'attivo',
            // Younger first is a later birth date; unknown ages last either way
            'eta' => fn (Builder $query, string $direction) => $query
                ->orderByRaw('data_nascita is null')
                ->orderBy('data_nascita', $direction === 'asc' ? 'desc' : 'asc'),
        ];
    }

    public function stats(): JsonResponse
    {
        Gate::authorize('viewAny', Student::class);

        return response()->json([
            'data' => [
                'total' => $this->query()->count(),
                'active' => $this->query()->where('attivo', true)->count(),
            ],
        ]);
    }
}
