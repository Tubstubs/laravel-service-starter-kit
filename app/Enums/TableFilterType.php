<?php

namespace App\Enums;

/**
 * How a data table filter reads its value from the query string. See TableQueryService.
 */
enum TableFilterType
{
    /** Any of a fixed list of values: filter[status]=open,pending. */
    case In;

    /** One exact value: filter[category]=12. */
    case Exact;

    /** ISO dates, either end open: filter[date]=2026-12-01..2026-12-15. */
    case DateRange;

    /** A local scope on the model, given the value: filter[active]=1 calls ->active('1'). */
    case Scope;
}
