<?php

namespace App\Http\Requests;

use App\Services\TableQueryService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The query string of a server-side data table, JSON:API style:
 * ?search=ana&filter[status]=open,pending&filter[date]=2026-12-01..2026-12-15&sort=-date,name&page=2&per_page=25
 *
 * This checks the shape. TableQueryService checks the names against what the table declares
 * (unknown ones are ignored) and refuses dates that don't read as a range.
 */
class TableRequest extends FormRequest
{
    /**
     * The route's own permission middleware decides who may see the list.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', Rule::in(TableQueryService::PER_PAGE_OPTIONS)],
            'sort' => ['nullable', 'string', 'max:200', 'regex:/^-?[a-z][a-z0-9_]*(,-?[a-z][a-z0-9_]*)*$/'],
            'filter' => ['nullable', 'array'],
            'filter.*' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'search.max' => 'Shorten the search to 100 characters or fewer.',
            'page.*' => 'Pick a page number from 1 up.',
            'per_page.*' => 'Show 10, 25, 50 or 100 rows a page.',
            'sort.*' => 'This list can’t be sorted that way.',
            'filter.*' => 'One of the filters can’t be read. Reset the filters and try again.',
        ];
    }

    /**
     * The search text, trimmed. Empty when there is none.
     */
    public function searchTerm(): string
    {
        return $this->string('search')->trim()->toString();
    }

    public function perPage(): int
    {
        $perPage = $this->integer('per_page');

        return in_array($perPage, TableQueryService::PER_PAGE_OPTIONS, true) ? $perPage : TableQueryService::DEFAULT_PER_PAGE;
    }

    /**
     * The sort as sent, for example "-date,name". Empty when the table's default applies.
     */
    public function sortParam(): string
    {
        return $this->string('sort')->toString();
    }

    /**
     * Every filter sent, by name, with its raw text. Names are not checked here.
     *
     * @return array<string, string>
     */
    public function filterValues(): array
    {
        $filters = $this->query('filter');

        if (! is_array($filters)) {
            return [];
        }

        $values = [];

        foreach ($filters as $name => $value) {
            if (is_string($name) && is_string($value) && trim($value) !== '') {
                $values[$name] = trim($value);
            }
        }

        return $values;
    }
}
