<?php

namespace App\Models\Builders;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use LogicException;

/**
 * Queries on the audit trail can read and add entries, never change or remove them.
 *
 * @extends Builder<AuditLog>
 */
class AuditLogBuilder extends Builder
{
    /**
     * @param  array<string, mixed>  $values
     */
    public function update(array $values): never
    {
        $this->refuse();
    }

    /**
     * @param  array<int|string, mixed>  $values
     * @param  array<int, string>|string  $uniqueBy
     * @param  array<int|string, mixed>|null  $update
     */
    public function upsert(array $values, $uniqueBy, $update = null): never
    {
        $this->refuse();
    }

    public function delete(): never
    {
        $this->refuse();
    }

    public function forceDelete(): never
    {
        $this->refuse();
    }

    /**
     * @param  mixed  $column
     * @param  float|int  $amount
     * @param  array<string, mixed>  $extra
     */
    public function increment($column, $amount = 1, array $extra = []): never
    {
        $this->refuse();
    }

    /**
     * @param  mixed  $column
     * @param  float|int  $amount
     * @param  array<string, mixed>  $extra
     */
    public function decrement($column, $amount = 1, array $extra = []): never
    {
        $this->refuse();
    }

    /**
     * @param  mixed  $column
     */
    public function touch($column = null): never
    {
        $this->refuse();
    }

    public function truncate(): never
    {
        $this->refuse();
    }

    /**
     * The rest of the plain query's ways to change rows.
     *
     * @param  string  $method
     * @param  array<mixed>  $parameters
     */
    public function __call($method, $parameters): mixed
    {
        if (in_array(strtolower($method), ['updateorinsert', 'updatefrom', 'incrementeach', 'decrementeach'], true)) {
            $this->refuse();
        }

        return parent::__call($method, $parameters);
    }

    private function refuse(): never
    {
        throw new LogicException('Audit trail entries are permanent: they cannot be changed or deleted.');
    }
}
