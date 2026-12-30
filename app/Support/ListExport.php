<?php

namespace App\Support;

use App\Services\TableQueryService;
use Closure;
use DateTimeInterface;
use Generator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * One list, ready to be written to a file by ListExportService: every row its search and
 * filters match, in the order on screen, not only the page being looked at.
 *
 * A column's width is in characters. A column with dates also has their format, one of the constants here.
 *
 * @phpstan-type ExportColumn array{width: int, format?: self::DATE|self::MONTH|self::DATE_TIME}
 * @phpstan-type ExportRow list<int|string|DateTimeInterface|null>
 */
final readonly class ListExport
{
    public const DATE = 'M j, Y';

    public const MONTH = 'M Y';

    public const DATE_TIME = 'M j, Y, g:i A';

    /**
     * @param  array<string, ExportColumn>  $columns  by heading
     * @param  array<string, string>  $filters  what narrows the list, in words, by label
     * @param  iterable<ExportRow>  $rows  read once, in batches
     */
    public function __construct(
        public string $title,
        public array $columns,
        public array $filters,
        public int $total,
        public iterable $rows,
    ) {}

    /**
     * @template TModel of Model
     *
     * @param  TableQueryService<TModel>  $table
     * @param  array<string, ExportColumn>  $columns
     * @param  array<string, string>  $filters
     * @param  Closure(Collection<int, TModel>): iterable<ExportRow>  $rows  turns a batch of records into rows
     */
    public static function of(TableQueryService $table, string $title, array $columns, array $filters, Closure $rows): self
    {
        $keys = $table->keys();

        return new self($title, $columns, $filters, count($keys), (function () use ($table, $keys, $rows): Generator {
            foreach ($table->batches($keys) as $batch) {
                foreach ($rows($batch) as $row) {
                    yield $row;
                }
            }
        })());
    }
}
