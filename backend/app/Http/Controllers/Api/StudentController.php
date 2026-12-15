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
            'data_nascita' => ['columns' => ['data_nascita'], 'relative' => 'between'],
        ];
    }

    protected function sortable(): array
    {
        return ['nome', 'cognome', 'email', 'telefono', 'attivo'];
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
