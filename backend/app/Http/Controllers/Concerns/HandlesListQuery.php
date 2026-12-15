<?php

namespace App\Http\Controllers\Concerns;

use Closure;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Server side of the frontend `useList` contract for `GET /{model}`, all in
 * the query string:
 * - filters[<field>][value], filters[<field>][relative]
 * - sort, direction, page, limit
 *
 * Controllers whitelist what can be filtered and sorted. Unknown filters or
 * operators are rejected with a 422; an unknown sort falls back to the default.
 */
trait HandlesListQuery
{
    private const MAX_PER_PAGE = 100;

    /**
     * Filterable fields, keyed by the field name the frontend sends.
     * - relative: the operator the field accepts (contains | equals | between | range)
     * - columns:  DB columns matched with OR (e.g. search over nome + cognome)
     * - apply:    alternative to columns for derived fields (e.g. a model scope);
     *             receives the query and the validated value
     *
     * @return array<string, array{
     *     relative: 'contains'|'equals'|'between'|'range',
     *     columns?: list<string>,
     *     apply?: callable(Builder, mixed): void
     * }>
     */
    abstract protected function filterable(): array;

    /**
     * What the list may be sorted by: column names, or a sort key mapped to a
     * callback for derived orders (e.g. a relation's columns, see orderByRelated);
     * the callback receives the query and 'asc' | 'desc'
     *
     * @return array<int|string, string|Closure(Builder, string): void>
     */
    abstract protected function sortable(): array;

    protected function applyFilters(Builder $query, Request $request): Builder
    {
        $filters = $request->input('filters', []);
        if (! is_array($filters)) {
            throw ValidationException::withMessages(['filters' => 'Formato dei filtri non valido.']);
        }

        $definitions = $this->filterable();

        foreach ($filters as $field => $filter) {
            $definition = $definitions[$field] ?? null;
            if ($definition === null || ($filter['relative'] ?? null) !== $definition['relative']) {
                throw ValidationException::withMessages(["filters.$field" => 'Filtro non supportato.']);
            }

            $value = $this->validatedValue($definition['relative'], $filter['value'] ?? null, $field);

            if (isset($definition['apply'])) {
                $definition['apply']($query, $value);

                continue;
            }

            $columns = $definition['columns'];
            match ($definition['relative']) {
                'contains' => $this->whereContains($query, $columns, $value),
                'equals' => $query->whereAny($columns, '=', $value),
                'between' => $this->whereRange($query, $columns, $value, 'whereDate'),
                'range' => $this->whereRange($query, $columns, $value, 'where'),
            };
        }

        return $query;
    }

    /** Interprets a filter value as a boolean ("1"/"0", true/false); 422 otherwise. */
    protected function booleanValue(mixed $value, string $field): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE)
            ?? $this->invalidValue($field);
    }

    protected function applySort(Builder $query, Request $request, string $defaultField): Builder
    {
        $field = $request->query('sort');
        $sortable = $this->sortable();
        $direction = strtoupper((string) $request->query('direction')) === 'DESC' ? 'desc' : 'asc';

        $callback = is_string($field) ? ($sortable[$field] ?? null) : null;
        if ($callback instanceof Closure) {
            $callback($query, $direction);
        } else {
            $query->orderBy(in_array($field, $sortable, true) ? $field : $defaultField, $direction);
        }

        // Secondary key keeps pagination stable when the sort column has ties
        return $query->orderBy('id');
    }

    /**
     * Orders by columns of a belongsTo relation, one subquery per column: a
     * join would mix the two tables' columns (id, nome…) in the response.
     *
     * @param  list<string>  $columns
     */
    protected function orderByRelated(Builder $query, string $relation, array $columns, string $direction): void
    {
        /** @var BelongsTo<Model, Model> $belongsTo */
        $belongsTo = $query->getModel()->{$relation}();

        foreach ($columns as $column) {
            $query->orderBy(
                $belongsTo->getRelated()->newQuery()
                    ->select($column)
                    ->whereColumn($belongsTo->getQualifiedOwnerKeyName(), $belongsTo->getQualifiedForeignKeyName()),
                $direction,
            );
        }
    }

    /**
     * Last step before a record goes into a response, list or single: the
     * place to hide fields a role may not read (see StudentController)
     */
    protected function present(Model $record): Model
    {
        return $record;
    }

    protected function paginatedResponse(Builder $query, Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('limit', 50), 1), self::MAX_PER_PAGE);
        $page = $query->paginate($perPage);

        return response()->json([
            'data' => array_map(fn (Model $record) => $this->present($record), $page->items()),
            'pagination' => [
                'total' => $page->total(),
                'per_page' => $page->perPage(),
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
            ],
        ]);
    }

    /**
     * Checks the value shape required by the operator:
     * contains → string, equals → scalar, between → [from, to] of "Y-m-d" or
     * null, range → [min, max] of whole numbers or null.
     */
    private function validatedValue(string $relative, mixed $value, string $field): mixed
    {
        $isPair = is_array($value) && count($value) === 2;

        return match ($relative) {
            'contains' => is_string($value) ? $value : $this->invalidValue($field),
            'equals' => is_scalar($value) ? $value : $this->invalidValue($field),
            'between' => $isPair
                ? array_map(fn ($date) => $this->parseDate($date, $field), array_values($value))
                : $this->invalidValue($field),
            'range' => $isPair
                ? array_map(fn ($number) => $this->parseWholeNumber($number, $field), array_values($value))
                : $this->invalidValue($field),
        };
    }

    /** Every word of the value must match at least one of the columns. */
    protected function whereContains(Builder $query, array $columns, string $value): void
    {
        $terms = preg_split('/\s+/', trim($value), -1, PREG_SPLIT_NO_EMPTY);
        foreach ($terms as $term) {
            $escaped = addcslashes($term, '\\%_');
            $query->whereAny($columns, 'like', "%{$escaped}%");
        }
    }

    /**
     * Open-ended range, ends included: either end may be null. $where is the
     * builder method comparing one end (whereDate for dates, where for numbers).
     */
    private function whereRange(Builder $query, array $columns, array $range, string $where): void
    {
        [$from, $to] = $range;
        if ($from === null && $to === null) {
            return;
        }

        $query->where(function (Builder $query) use ($columns, $from, $to, $where) {
            foreach ($columns as $column) {
                $query->orWhere(function (Builder $query) use ($column, $from, $to, $where) {
                    if ($from !== null) {
                        $query->{$where}($column, '>=', $from);
                    }
                    if ($to !== null) {
                        $query->{$where}($column, '<=', $to);
                    }
                });
            }
        });
    }

    private function parseDate(mixed $date, string $field): ?string
    {
        if ($date === null || $date === '') {
            return null;
        }

        $parsed = is_string($date) ? DateTimeImmutable::createFromFormat('!Y-m-d', $date) : false;
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            $this->invalidValue($field);
        }

        return $date;
    }

    /** 0 to 999 (ages, counts), as a number or a string of digits; "" is an open end */
    private function parseWholeNumber(mixed $number, string $field): ?int
    {
        if ($number === null || $number === '') {
            return null;
        }
        if (! (is_int($number) || is_string($number)) || ! preg_match('/^\d{1,3}$/', (string) $number)) {
            $this->invalidValue($field);
        }

        return (int) $number;
    }

    private function invalidValue(string $field): never
    {
        throw ValidationException::withMessages(["filters.$field" => 'Valore del filtro non valido.']);
    }
}
