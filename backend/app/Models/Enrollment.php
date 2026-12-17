<?php

namespace App\Models;

use Database\Factories\EnrollmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_id',
    'instrument_id',
    'teacher_id',
    'data_inizio',
    'attivo',
    'note',
])]
class Enrollment extends Model
{
    /** @use HasFactory<EnrollmentFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'data_inizio' => 'date:Y-m-d',
            'attivo' => 'boolean',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<Instrument, $this> */
    public function instrument(): BelongsTo
    {
        return $this->belongsTo(Instrument::class);
    }

    /** @return BelongsTo<Teacher, $this> */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    /**
     * The enrollments a user may reach: all of them, except for a role that
     * sees only its own students (an insegnante), who reaches their own active
     * ones (an ended one is history, and with it the student's data). The rule
     * of record-level access: Student::visibleTo follows it.
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if (! $user->role->seesOnlyOwnStudents()) {
            return;
        }

        $user->teacher_id === null
            ? $query->whereKey([]) // account not linked to a teacher record yet: nothing
            : $query->taughtBy($user->teacher_id);
    }

    /** What a teacher record teaches now: its active enrollments (also the dashboard's) */
    #[Scope]
    protected function taughtBy(Builder $query, int $teacherId): void
    {
        $query->where('teacher_id', $teacherId)->where('attivo', true);
    }
}
