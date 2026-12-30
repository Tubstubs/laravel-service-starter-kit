import {
    endOfMonth,
    getLocalTimeZone,
    parseDate,
    startOfMonth,
    today,
} from '@internationalized/date';
import type { DateValue, CalendarDate } from '@internationalized/date';

/** A date range as ISO strings (YYYY-MM-DD). Either end may be open. */
export type IsoDateRange = { start: string | null; end: string | null };

const isoPattern = /^\d{4}-\d{2}-\d{2}$/;

/** Reads an ISO date (YYYY-MM-DD). Anything else gives undefined. */
export function fromIso(
    value: string | null | undefined,
): CalendarDate | undefined {
    if (!value || !isoPattern.test(value)) {
        return undefined;
    }

    try {
        return parseDate(value);
    } catch {
        return undefined;
    }
}

/** The ISO string of a calendar date, or null. */
export function toIso(value: DateValue | null | undefined): string | null {
    return value ? value.toString().slice(0, 10) : null;
}

/** Today where the user is, as an ISO string. */
export function todayIso(): string {
    return today(getLocalTimeZone()).toString();
}

const longDate = new Intl.DateTimeFormat('en-PH', { dateStyle: 'medium' });

/** "Dec 17, 2026" for an ISO date; the input itself when it is not one. */
export function formatIsoDate(value: string): string {
    const date = fromIso(value);

    return date ? longDate.format(date.toDate(getLocalTimeZone())) : value;
}

const longMonth = new Intl.DateTimeFormat('en-PH', {
    month: 'long',
    year: 'numeric',
});

/** "December 2026" for any ISO date in the month. */
export function formatIsoMonth(value: string): string {
    const date = fromIso(value);

    return date ? longMonth.format(date.toDate(getLocalTimeZone())) : value;
}

/** "Dec 1 – 15, 2026", "Since Dec 1, 2026" or "Until Dec 15, 2026". */
export function formatIsoRange(range: IsoDateRange): string {
    const start = fromIso(range.start);
    const end = fromIso(range.end);
    const zone = getLocalTimeZone();

    if (start && end) {
        return longDate.formatRange(start.toDate(zone), end.toDate(zone));
    }

    if (start) {
        return `Since ${longDate.format(start.toDate(zone))}`;
    }

    if (end) {
        return `Until ${longDate.format(end.toDate(zone))}`;
    }

    return '';
}

export type DateRangePreset = { label: string; range: IsoDateRange };

/** Quick picks shown beside a range calendar: this month and last month. */
export function monthPresets(): DateRangePreset[] {
    const now = today(getLocalTimeZone());
    const lastMonth = now.subtract({ months: 1 });

    return [
        {
            label: 'This Month',
            range: {
                start: toIso(startOfMonth(now)),
                end: toIso(endOfMonth(now)),
            },
        },
        {
            label: 'Last Month',
            range: {
                start: toIso(startOfMonth(lastMonth)),
                end: toIso(endOfMonth(lastMonth)),
            },
        },
    ];
}

const longDateTime = new Intl.DateTimeFormat('en-PH', {
    dateStyle: 'medium',
    timeStyle: 'short',
});

/** "Dec 17, 2026, 3:05 PM" for an ISO date and time; an empty string when there is none. */
export function formatDateTime(value: string | null | undefined): string {
    return value ? longDateTime.format(new Date(value)) : '';
}

const shortTime = new Intl.DateTimeFormat('en-PH', { timeStyle: 'short' });

/** "2:30 PM" for a 24-hour "14:30". */
export function formatClockTime(value: string): string {
    const [hours, minutes] = value.split(':').map(Number);

    return shortTime.format(new Date(2000, 0, 1, hours, minutes));
}
