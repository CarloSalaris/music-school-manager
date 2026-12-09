<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * The five actions of `Route::apiResource` for one model. A concrete
 * controller only declares the model, its form request and the list
 * whitelists (filterable/sortable, from HandlesListQuery). Every action is
 * authorized by the model's policy before it validates or touches data.
 */
abstract class CrudController extends Controller
{
    use HandlesListQuery;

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

        return response()->json(['data' => $record]);
    }

    public function store(): JsonResponse
    {
        Gate::authorize('create', $this->model());

        $record = $this->query()->create($this->validated());

        // refresh(): the response carries the columns' DB defaults too
        return response()->json(['data' => $record->refresh()], 201);
    }

    public function update(string $id): JsonResponse
    {
        $record = $this->find($id);
        Gate::authorize('update', $record);

        $record->update($this->validated());

        return response()->json(['data' => $record->refresh()]);
    }

    public function destroy(string $id): Response
    {
        $record = $this->find($id);
        Gate::authorize('delete', $record);

        $record->delete();

        return response()->noContent();
    }

    protected function find(string $id): Model
    {
        return $this->query()->findOrFail($id);
    }

    /** Resolving a form request from the container validates it, like a type-hint would */
    private function validated(): array
    {
        return app($this->formRequest())->validated();
    }
}
