<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Instrument;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Options for the frontend's selects (LookupStore), several per request:
 * GET /lookups?names[]=instruments&names[]=roles
 * → { data: { instruments: [{ value, label, disabled? }], roles: [...] } }
 *
 * Each lookup is guarded by the viewAny policy of the records it lists.
 */
class LookupController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $sources = $this->sources($request->user());

        $names = $request->validate([
            'names' => 'required|array',
            'names.*' => ['string', Rule::in(array_keys($sources))],
        ])['names'];

        $data = [];
        foreach (array_unique($names) as $name) {
            [$model, $options] = $sources[$name];
            if ($model !== null) {
                Gate::authorize('viewAny', $model);
            }
            $data[$name] = $options();
        }

        return response()->json(['data' => $data]);
    }

    /**
     * name => [model whose viewAny policy guards the lookup (null: anyone signed in), options].
     * Options listing records the user may reach only in part go through the same scope as their API.
     *
     * @return array<string, array{class-string|null, callable(): list<array<string, mixed>>}>
     */
    private function sources(User $user): array
    {
        return [
            // What the school teaches and who teaches it: names, not personal data,
            // and a teacher's read-only forms and filters show them
            'instruments' => [null, fn () => Instrument::orderBy('nome')->get()
                ->map(fn (Instrument $instrument) => [
                    'value' => $instrument->id,
                    'label' => $instrument->nome,
                    // Still listed, so a record that has it shows it, but not offered
                    'disabled' => ! $instrument->attivo,
                ])
                ->all()],
            'students' => [Student::class, fn () => Student::visibleTo($user)->orderBy('cognome')->orderBy('nome')->get()
                ->map(fn (Student $student) => [
                    'value' => $student->id,
                    'label' => "{$student->cognome} {$student->nome}",
                    'disabled' => ! $student->attivo,
                ])
                ->all()],
            // Open like 'instruments': names only, no contacts
            'teachers' => [null, fn () => Teacher::with('instruments')->orderBy('cognome')->orderBy('nome')->get()
                ->map(fn (Teacher $teacher) => [
                    'value' => $teacher->id,
                    'label' => "{$teacher->cognome} {$teacher->nome}",
                    'disabled' => ! $teacher->attivo,
                    // A form can offer only the teachers of the chosen instrument
                    'instrument_ids' => $teacher->instrument_ids,
                ])
                ->all()],
            // Not secret, and everyone sees their own in their account form
            'roles' => [null, fn () => array_map(
                fn (Role $role) => ['value' => $role->value, 'label' => $role->label()],
                Role::cases(),
            )],
        ];
    }
}
