<?php

namespace App\Services;

use App\Enums\TableFilterType;
use App\Http\Requests\TableRequest;
use Carbon\CarbonImmutable;
use Closure;
use Generator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Searches, filters, sorts and pages a list for a server-side data table, from a TableRequest.
 *
 *     $table = TableQueryService::for(AiRequestLog::query()->with('user'), $request)
 *         ->search(['model', 'user.name'])
 *         ->filters([
 *             TableQueryService::in('status', 'status', AiCallStatus::values()),
 *             TableQueryService::dateRange('date', 'created_at'),
 *         ])
 *         ->sorts(['date' => 'created_at', 'tokens' => 'input_tokens'], default: '-date');
 *
 *     $table->paginate();  // one page, links keep the query string
 *     $table->facets();    // ['status' => ['Success' => 12, 'Failed' => 2]]
 *     $table->keys();      // every matching row, for an export (ListExport)
 *
 * Safe by construction: only names the table declares reach SQL, values are bound
 * parameters, and every condition sits in its own where group, so the caller's scope
 * (one team, one region) is never widened. A "relation.column" name searches or filters
 * through whereHas.
 *
 * @template TModel of Model
 *
 * @phpstan-type TableFilter array{name: string, type: TableFilterType, target: string, options: list<string>|null, matching?: (Closure(list<string>): (list<string>|Builder<covariant Model>))|null, default?: string|null}
 */
final class TableQueryService
{
    /** @var list<int> */
    public const PER_PAGE_OPTIONS = [10, 25, 50, 100];

    public const DEFAULT_PER_PAGE = 25;

    /** How many rows an export loads at a time. */
    private const BATCH = 500;

    /** @var list<string> */
    private array $searchColumns = [];

    /** @var (Closure(Builder<TModel>, string): mixed)|null */
    private ?Closure $alsoSearch = null;

    /** @var array<string, TableFilter> */
    private array $filters = [];

    /** @var array<string, string> */
    private array $sorts = [];

    private string $defaultSort = '';

    /**
     * @param  Builder<TModel>  $query  already limited to what the user may see
     */
    private function __construct(
        private readonly Builder $query,
        private readonly TableRequest $request,
    ) {}

    /**
     * @template TForModel of Model
     *
     * @param  Builder<TForModel>  $query  already limited to what the user may see
     * @return self<TForModel>
     */
    public static function for(Builder $query, TableRequest $request): self
    {
        return new self($query, $request);
    }

    /**
     * Any of the given values: filter[status]=open,pending. Values outside the list are ignored.
     * Facets count each value. When the column does not hold the options themselves, $matching turns the
     * picked options into the column's values, as a list or a query. $default applies while the filter is not used
     * and nothing is searched, so a search still finds every row.
     *
     * @param  list<string>  $options
     * @param  (Closure(list<string>): (list<string>|Builder<covariant Model>))|null  $matching
     * @return TableFilter
     */
    public static function in(string $name, string $column, array $options, ?Closure $matching = null, ?string $default = null): array
    {
        return ['name' => $name, 'type' => TableFilterType::In, 'target' => $column, 'options' => $options, 'matching' => $matching, 'default' => $default];
    }

    /**
     * One exact value: filter[category]=12. With options, other values are ignored and facets count each.
     *
     * @param  list<string>|null  $options
     * @return TableFilter
     */
    public static function exact(string $name, string $column, ?array $options = null): array
    {
        return ['name' => $name, 'type' => TableFilterType::Exact, 'target' => $column, 'options' => $options];
    }

    /**
     * ISO dates, either end open, end date included: filter[date]=2026-12-01..2026-12-15,
     * 2026-12-01.., ..2026-12-15 or one day 2026-12-01. Anything else is refused.
     *
     * @return TableFilter
     */
    public static function dateRange(string $name, string $column): array
    {
        return ['name' => $name, 'type' => TableFilterType::DateRange, 'target' => $column, 'options' => null];
    }

    /**
     * A local scope on the model, called with the value: scope('active', 'active') calls ->active($value).
     *
     * @return TableFilter
     */
    public static function scope(string $name, string $scope): array
    {
        return ['name' => $name, 'type' => TableFilterType::Scope, 'target' => $scope, 'options' => null];
    }

    /**
     * The columns the search box looks in. "relation.column" looks in a related model. $also adds
     * a condition of its own for what columns can't say, called with the query and the LIKE pattern.
     *
     * @param  list<string>  $columns
     * @param  (Closure(Builder<TModel>, string): mixed)|null  $also
     * @return $this
     */
    public function search(array $columns, ?Closure $also = null): self
    {
        $this->searchColumns = $columns;
        $this->alsoSearch = $also;

        return $this;
    }

    /**
     * Date filters are read here, so a bad date is refused with the page request itself,
     * not later inside a deferred prop.
     *
     * @param  list<TableFilter>  $filters
     * @return $this
     *
     * @throws ValidationException when a date filter can't be read
     */
    public function filters(array $filters): self
    {
        $values = $this->request->filterValues();

        foreach ($filters as $filter) {
            $this->filters[$filter['name']] = $filter;

            if ($filter['type'] === TableFilterType::DateRange && isset($values[$filter['name']])) {
                $this->dateBounds($filter['name'], $values[$filter['name']]);
            }
        }

        return $this;
    }

    /**
     * The sorts the table offers, public name => column, and the one used when none is asked for.
     * "relation.column" sorts by a column of the model this row belongs to.
     *
     * @param  array<string, string>  $sorts
     * @param  string  $default  like "-date" (newest first) or "name,-date"
     * @return $this
     */
    public function sorts(array $sorts, string $default = ''): self
    {
        $this->sorts = $sorts;
        $this->defaultSort = $default;

        return $this;
    }

    /**
     * One page of matching rows. Page links keep the search, filters and sort.
     *
     * @return LengthAwarePaginator<int, TModel>
     *
     * @throws ValidationException when a date filter can't be read
     */
    public function paginate(): LengthAwarePaginator
    {
        $query = $this->filtered();
        $this->applySort($query);

        return $query->paginate($this->request->perPage())->withQueryString();
    }

    /**
     * For each filter with a fixed list of values, how many rows each value would show.
     * A facet applies the search and every other filter, but not its own, so its counts
     * say what picking another value would give.
     *
     * @return array<string, array<string, int>>
     *
     * @throws ValidationException when a date filter can't be read
     */
    public function facets(): array
    {
        $facets = [];

        foreach ($this->filters as $name => $filter) {
            if ($filter['options'] === null) {
                continue;
            }

            $base = $this->filtered(except: $name);

            foreach ($filter['options'] as $option) {
                $facets[$name][$option] = $base->clone()
                    ->where(fn (Builder $group) => $this->onColumn($group, $filter['target'], fn (Builder $query, string $column) => $query->whereIn($column, $this->values($filter, [$option]))))
                    ->count();
            }
        }

        return $facets;
    }

    /**
     * The key of every matching row, in the list's order. Read once, so a row added while an export
     * is being made can't repeat or push out another.
     *
     * @return list<int|string>
     *
     * @throws ValidationException when a date filter can't be read
     */
    public function keys(): array
    {
        $query = $this->filtered();
        $this->applySort($query);

        /** @var list<int|string> */
        return array_values($query->toBase()->pluck($query->getModel()->getQualifiedKeyName())->all());
    }

    /**
     * The rows with these keys, in this order, a few hundred at a time.
     *
     * @param  list<int|string>  $keys
     * @return Generator<int, Collection<int, TModel>>
     */
    public function batches(array $keys): Generator
    {
        foreach (array_chunk($keys, self::BATCH) as $chunk) {
            $found = $this->query->clone()->whereKey($chunk)->get()->getDictionary();

            yield new Collection(array_values(array_filter(array_map(fn (int|string $key): ?Model => $found[$key] ?? null, $chunk))));
        }
    }

    /**
     * What narrows the list, in words: ['Search' => 'ana', 'Status' => 'Active', 'Requested' => 'Dec 1, 2026 to Dec 15, 2026'].
     * Values that are not options are left out, as the list ignores them too.
     *
     * @param  array<string, array{label: string, options?: list<array{value: string, label: string}>}>  $fields  by filter name; no options for dates
     * @return array<string, string>
     *
     * @throws ValidationException when a date filter can't be read
     */
    public function describe(array $fields): array
    {
        $search = $this->request->searchTerm();
        $words = $search === '' ? [] : ['Search' => $search];

        foreach ($fields as $name => $field) {
            $value = $this->valueOf($name);

            if ($value === null) {
                continue;
            }

            $text = isset($field['options'])
                ? implode(', ', array_column(array_filter($field['options'], fn (array $option): bool => in_array($option['value'], array_map('trim', explode(',', $value)), true)), 'label'))
                : $this->describeDates($name, $value);

            if ($text !== '') {
                $words[$field['label']] = $text;
            }
        }

        return $words;
    }

    /** What a filter is set to, or its default while nothing is searched. */
    private function valueOf(string $name): ?string
    {
        return $this->request->filterValues()[$name]
            ?? ($this->request->searchTerm() === '' ? $this->filters[$name]['default'] ?? null : null);
    }

    /**
     * @throws ValidationException
     */
    private function describeDates(string $name, string $value): string
    {
        [$start, $end] = array_map(fn (?CarbonImmutable $date): ?string => $date?->format('M j, Y'), $this->dateBounds($name, $value));

        return match (true) {
            $start === null => "Up to {$end}",
            $end === null => "From {$start}",
            $start === $end => $start,
            default => "{$start} to {$end}",
        };
    }

    /**
     * The caller's query with the search and the filters (all, or all but one) applied.
     *
     * @return Builder<TModel>
     */
    private function filtered(?string $except = null): Builder
    {
        $query = $this->query->clone();
        $this->applySearch($query);

        foreach ($this->filters as $name => $filter) {
            $value = $this->valueOf($name);

            if ($name !== $except && $value !== null) {
                $this->applyFilter($query, $filter, $value);
            }
        }

        return $query;
    }

    /**
     * @param  Builder<TModel>  $query
     */
    private function applySearch(Builder $query): void
    {
        $search = $this->request->searchTerm();

        if ($search === '' || $this->searchColumns === []) {
            return;
        }

        // % and _ are LIKE wildcards; escaped, they match themselves (MySQL's default escape is \).
        $pattern = '%'.addcslashes($search, '\\%_').'%';

        $query->where(function (Builder $group) use ($pattern): void {
            foreach ($this->searchColumns as $target) {
                $group->orWhere(fn (Builder $one) => $this->onColumn($one, $target, fn (Builder $inner, string $column) => $inner->where($column, 'like', $pattern)));
            }

            $also = $this->alsoSearch;

            if ($also !== null) {
                $group->orWhere(fn (Builder $one) => $also($one, $pattern));
            }
        });
    }

    /**
     * @param  Builder<TModel>  $query
     * @param  TableFilter  $filter
     *
     * @throws ValidationException
     */
    private function applyFilter(Builder $query, array $filter, string $raw): void
    {
        switch ($filter['type']) {
            case TableFilterType::In:
                $picked = array_values(array_intersect(array_map('trim', explode(',', $raw)), $filter['options'] ?? []));

                if ($picked !== []) {
                    $query->where(fn (Builder $group) => $this->onColumn($group, $filter['target'], fn (Builder $inner, string $column) => $inner->whereIn($column, $this->values($filter, $picked))));
                }

                break;

            case TableFilterType::Exact:
                if ($filter['options'] === null || in_array($raw, $filter['options'], true)) {
                    $query->where(fn (Builder $group) => $this->onColumn($group, $filter['target'], fn (Builder $inner, string $column) => $inner->where($column, $raw)));
                }

                break;

            case TableFilterType::DateRange:
                [$start, $end] = $this->dateBounds($filter['name'], $raw);
                $query->where(fn (Builder $group) => $this->onColumn($group, $filter['target'], function (Builder $inner, string $column) use ($start, $end): void {
                    if ($start !== null) {
                        $inner->where($column, '>=', $start);
                    }

                    if ($end !== null) {
                        $inner->where($column, '<', $end->addDay());
                    }
                }));

                break;

            case TableFilterType::Scope:
                $query->where(fn (Builder $group) => $group->scopes([$filter['target'] => [$raw]]));

                break;
        }
    }

    /**
     * What the filter's column must be one of, for the picked options.
     *
     * @param  TableFilter  $filter
     * @param  list<string>  $picked
     * @return list<string>|Builder<covariant Model>
     */
    private function values(array $filter, array $picked): array|Builder
    {
        $matching = $filter['matching'] ?? null;

        return $matching === null ? $picked : $matching($picked);
    }

    /**
     * Runs a condition on a column of this model, or on a related model's column through whereHas
     * when the target is "relation.column".
     *
     * @template TQueryModel of Model
     *
     * @param  Builder<TQueryModel>  $query
     * @param  Closure(Builder<covariant Model>, string): mixed  $condition
     */
    private function onColumn(Builder $query, string $target, Closure $condition): void
    {
        if (! str_contains($target, '.')) {
            $condition($query, $query->qualifyColumn($target));

            return;
        }

        $column = Str::afterLast($target, '.');

        $query->whereHas(Str::beforeLast($target, '.'), function (Builder $related) use ($condition, $column): void {
            $condition($related, $related->qualifyColumn($column));
        });
    }

    /**
     * Reads "start..end", "start..", "..end" or one day into the first and last day, inclusive.
     *
     * @return array{0: CarbonImmutable|null, 1: CarbonImmutable|null}
     *
     * @throws ValidationException
     */
    private function dateBounds(string $name, string $raw): array
    {
        [$from, $to] = str_contains($raw, '..') ? explode('..', $raw, 2) : [$raw, $raw];

        $start = $this->isoDate($from);
        $end = $this->isoDate($to);

        $unreadable = ($from !== '' && $start === null) || ($to !== '' && $end === null) || ($start === null && $end === null);

        if ($unreadable || ($start !== null && $end !== null && $end->lt($start))) {
            throw ValidationException::withMessages([
                "filter.{$name}" => 'Use dates like 2026-12-01..2026-12-15, with the end on or after the start.',
            ]);
        }

        return [$start, $end];
    }

    /**
     * A real calendar date in YYYY-MM-DD at the start of the day, or null.
     */
    private function isoDate(string $value): ?CarbonImmutable
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);

        // createFromFormat rolls 2026-02-30 over to March; a real date reads back the same.
        return $date instanceof CarbonImmutable && $date->format('Y-m-d') === $value ? $date : null;
    }

    /**
     * Orders by the asked sorts the table declares (others are ignored), or the default,
     * then by the key so paging is stable when values tie.
     *
     * @param  Builder<TModel>  $query
     */
    private function applySort(Builder $query): void
    {
        $sorts = $this->declaredSorts($this->request->sortParam());

        if ($sorts === []) {
            $sorts = $this->declaredSorts($this->defaultSort);
        }

        $query->reorder();

        foreach ($sorts as $name => $descending) {
            $query->orderBy($this->sortTarget($query, $this->sorts[$name]), $descending ? 'desc' : 'asc');
        }

        $query->orderBy($query->getModel()->getQualifiedKeyName(), reset($sorts) === true ? 'desc' : 'asc');
    }

    /**
     * The column to order by, or for "relation.column" a subquery for the related row's column.
     *
     * @param  Builder<TModel>  $query
     * @return string|Builder<covariant Model>
     */
    private function sortTarget(Builder $query, string $target): string|Builder
    {
        if (! str_contains($target, '.')) {
            return $query->qualifyColumn($target);
        }

        $relation = $query->getRelation(Str::beforeLast($target, '.'));

        if (! $relation instanceof BelongsTo) {
            throw new LogicException("A table can sort by a belongs-to relation only, not {$target}.");
        }

        $related = $relation->getRelated()->newQuery();

        return $related
            ->select($related->qualifyColumn(Str::afterLast($target, '.')))
            ->whereColumn($relation->getQualifiedOwnerKeyName(), $relation->getQualifiedForeignKeyName());
    }

    /**
     * "-date,name" into ['date' => true, 'name' => false], keeping only declared names.
     *
     * @return array<string, bool> name => descending
     */
    private function declaredSorts(string $sort): array
    {
        $sorts = [];

        foreach (explode(',', $sort) as $term) {
            $descending = str_starts_with($term, '-');
            $name = ltrim($term, '-');

            if (isset($this->sorts[$name]) && ! isset($sorts[$name])) {
                $sorts[$name] = $descending;
            }
        }

        return $sorts;
    }
}
