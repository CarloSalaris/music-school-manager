<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * The five actions of `Route::apiResource` for one model. A concrete
 * controller only declares the model, its form request and the list
 * whitelists (filterable/sortable, from HandlesListQuery). Every action is
 * authorized by the model's policy before it validates or touches data, and
 * every record it returns goes through present().
 */
abstract class CrudController extends Controller
{
    use HandlesListQuery;

    /** SQLSTATE of a foreign key (or unique) violation, in MySQL and SQLite alike */
    private const INTEGRITY_CONSTRAINT_VIOLATION = '23000';

    /** @return class-string<Model> */
    abstract protected function model(): string;

    /** @return class-string<FormRequest> Rules for both create and update */
    abstract protected function formRequest(): string;

    /** Column the list is sorted by when the request names none (or an unknown one) */
    abstract protected function defaultSort(): string;

    /**
     * Starting query of every action, single record included: the place for
     * eager loading and for scoping the records a role may see.
     */
    protected function query(): Builder
    {
        return $this->model()::query();
    }

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', $this->model());

        $query = $this->query();
        $this->applyFilters($query, $request);
        $this->applySort($query, $request, $this->defaultSort());

        return $this->paginatedResponse($query, $request);
    }

    public function show(string $id): JsonResponse
    {
        $record = $this->find($id);
        Gate::authorize('view', $record);

        return response()->json(['data' => $this->present($record)]);
    }

    public function store(): JsonResponse
    {
        Gate::authorize('create', $this->model());

        $data = $this->validated();
        $record = new ($this->model());
        DB::transaction(fn () => $this->save($record, $data));

        // Reloaded through query(): the response is what show() returns, with
        // the columns' DB defaults and the eager-loaded relations
        return response()->json(['data' => $this->present($this->find($record->getKey()))], 201);
    }

    public function update(string $id): JsonResponse
    {
        $record = $this->find($id);
        Gate::authorize('update', $record);

        $data = $this->validated();
        DB::transaction(fn () => $this->save($record, $data));

        return response()->json(['data' => $this->present($this->find($id))]);
    }

    public function destroy(string $id): JsonResponse|Response
    {
        $record = $this->find($id);
        Gate::authorize('delete', $record);

        try {
            $record->delete();
        } catch (QueryException $e) {
            // A foreign key still points at the record (e.g. an instrument
            // that teachers teach): refused by the database, explained here
            if ($e->getCode() !== self::INTEGRITY_CONSTRAINT_VIOLATION) {
                throw $e;
            }

            return response()->json([
                'error' => 'Impossibile eliminare: l\'elemento è collegato ad altri dati.',
            ], 409);
        }

        return response()->noContent();
    }

    /**
     * Writes the validated data, inside a transaction. Override it to save
     * relations too (e.g. sync a many-to-many from an array of ids).
     */
    protected function save(Model $record, array $data): void
    {
        $record->fill($data)->save();
    }

    protected function find(int|string $id): Model
    {
        return $this->query()->findOrFail($id);
    }

    /** Resolving a form request from the container validates it, like a type-hint would */
    private function validated(): array
    {
        return app($this->formRequest())->validated();
    }
}
