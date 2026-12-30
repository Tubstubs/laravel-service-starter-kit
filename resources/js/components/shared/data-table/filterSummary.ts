import { formatIsoRange } from '@/lib/dates';
import type { IsoDateRange } from '@/lib/dates';
import type { Option } from '@/lib/displayOptions';

/** The values in a faceted filter's address value: "open,pending". */
export function pickedValues(value: string | undefined): Set<string> {
    return new Set((value ?? '').split(',').filter((item) => item !== ''));
}

/** What a faceted filter says is picked, in words; two or fewer by name, more as a count. */
export function facetSummary(
    options: Option<string>[],
    value: string | undefined,
): string | null {
    const picked = pickedValues(value);
    const labels = options
        .filter((option) => picked.has(option.value))
        .map((option) => option.label);

    if (labels.length === 0) {
        return null;
    }

    return labels.length > 2 ? `${labels.length} picked` : labels.join(', ');
}

/** A date filter's address value, 2026-12-01..2026-12-15, as a range; either end may be open. */
export function readRange(value: string | undefined): IsoDateRange {
    const [start = '', end = ''] = (value ?? '').split('..');

    return { start: start || null, end: end || null };
}

export function rangeSummary(value: string | undefined): string | null {
    return value ? formatIsoRange(readRange(value)) || null : null;
}
