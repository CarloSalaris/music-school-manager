<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The home page's numbers in one request, each section only for whoever may
 * read it:
 * - school: the whole school's counts, one per resource the role may view;
 * - checks: active students the office should look at;
 * - teaching: the active enrollments of the user's own teacher record, for
 *   anyone who teaches (an admin too). An insegnante not linked to a record
 *   yet gets `linked: false`.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = [];

        // A role that sees only its own students finds its numbers in teaching
        if (! $user->role->seesOnlyOwnStudents()) {
            $school = $this->school($user);
            if ($school !== []) {
                $data['school'] = $school;
            }
            if ($user->can('viewAny', Student::class)) {
                $data['checks'] = $this->checks();
            }
        }

        if ($user->teacher_id !== null) {
            $data['teaching'] = $this->teaching($user->teacher_id);
        } elseif ($user->role->seesOnlyOwnStudents()) {
            $data['teaching'] = ['linked' => false];
        }

        return response()->json(['data' => $data]);
    }

    /** @return array<string, array<string, int>> */
    private function school(User $user): array
    {
        $school = [];

        if ($user->can('viewAny', Student::class)) {
            $active = Student::where('attivo', true)->count();
            $school['students'] = [
                'active' => $active,
                'inactive' => Student::count() - $active,
            ];
        }
        if ($user->can('viewAny', Enrollment::class)) {
            $school['enrollments'] = ['active' => Enrollment::where('attivo', true)->count()];
        }
        if ($user->can('viewAny', Teacher::class)) {
            $school['teachers'] = ['active' => Teacher::where('attivo', true)->count()];
        }

        return $school;
    }

    /** @return array<string, int> */
    private function checks(): array
    {
        return [
            // Paying for nothing, or left active by mistake
            'students_without_enrollment' => Student::where('attivo', true)
                ->conIscrizioneAttiva(false)
                ->count(),
            // The school would call the minor, not a parent or guardian
            'minors_without_referente' => Student::where('attivo', true)
                ->minorenne()
                ->where('contatto_referente', false)
                ->count(),
        ];
    }

    /** @return array<string, mixed> */
    private function teaching(int $teacherId): array
    {
        return [
            'linked' => true,
            'teacher_id' => $teacherId,
            'students' => Enrollment::taughtBy($teacherId)->distinct()->count('student_id'),
            'instruments' => Enrollment::taughtBy($teacherId)
                ->with('instrument:id,nome')
                ->selectRaw('instrument_id, count(distinct student_id) as students')
                ->groupBy('instrument_id')
                ->get()
                ->map(fn (Enrollment $row) => [
                    'id' => $row->instrument_id,
                    'nome' => $row->instrument->nome,
                    'students' => (int) $row->students,
                ])
                ->sortBy('nome')
                ->values()
                ->all(),
        ];
    }
}
