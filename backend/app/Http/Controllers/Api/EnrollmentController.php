<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\CrudController;
use App\Http\Requests\EnrollmentRequest;
use App\Models\Enrollment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class EnrollmentController extends CrudController
{
    protected function model(): string
    {
        return Enrollment::class;
    }

    protected function formRequest(): string
    {
        return EnrollmentRequest::class;
    }

    /**
     * Only what the user may reach (Enrollment::visibleTo). Whole related
     * models, not a few columns: the student and the teacher append derived
     * values that read other columns and relations.
     */
    protected function query(): Builder
    {
        return Enrollment::query()
            ->visibleTo(request()->user())
            ->with(['student', 'instrument', 'teacher.instruments']);
    }

    /** @param  Enrollment  $record */
    protected function present(Model $record): Model
    {
        $record->student->hidePrivateFrom(request()->user());

        return $record;
    }

    protected function defaultSort(): string
    {
        return 'data_inizio';
    }

    protected function filterable(): array
    {
        return [
            // Virtual field: every word against the student's nome/cognome
            'search' => [
                'relative' => 'contains',
                'apply' => fn (Builder $query, string $value) => $query->whereHas(
                    'student',
                    fn (Builder $student) => $this->whereContains($student, ['nome', 'cognome'], $value),
                ),
            ],
            'student' => ['columns' => ['student_id'], 'relative' => 'equals'],
            'instrument' => ['columns' => ['instrument_id'], 'relative' => 'equals'],
            'teacher' => ['columns' => ['teacher_id'], 'relative' => 'equals'],
            'attivo' => ['columns' => ['attivo'], 'relative' => 'equals'],
            'data_inizio' => ['columns' => ['data_inizio'], 'relative' => 'between'],
        ];
    }

    protected function sortable(): array
    {
        return [
            'data_inizio',
            'attivo',
            // The list groups a student's enrollments: by name, then by the
            // student's id, so two students with the same name don't mix
            'student_id' => function (Builder $query, string $direction) {
                $this->orderByRelated($query, 'student', ['cognome', 'nome'], $direction);
                $query->orderBy('student_id', $direction);
            },
            'instrument' => fn (Builder $query, string $direction) => $this->orderByRelated($query, 'instrument', ['nome'], $direction),
            'teacher' => fn (Builder $query, string $direction) => $this->orderByRelated($query, 'teacher', ['cognome', 'nome'], $direction),
        ];
    }
}
