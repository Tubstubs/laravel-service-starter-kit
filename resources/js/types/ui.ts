export type Appearance = 'light' | 'dark' | 'system';
export type TextSize = 'default' | 'large' | 'larger';
export type Contrast = 'system' | 'standard' | 'high';
export type Motion = 'system' | 'full' | 'reduced';
export type ThemeColor =
    | 'blue'
    | 'teal'
    | 'plum'
    | 'graphite'
    | 'violet'
    | 'ocean'
    | 'cocoa'
    | 'forest';

export type DisplaySettings = {
    appearance: Appearance;
    text_size: TextSize;
    contrast: Contrast;
    motion: Motion;
};

export type AppVariant = 'header' | 'sidebar';

export type FlashToast = {
    type: 'success' | 'info' | 'warning' | 'error';
    message: string;
};
/** The fixed StatusPill colors. Each one means a kind of state, not a look. */
export type StatusTone = 'neutral' | 'info' | 'success' | 'warning' | 'danger';

/** One label and value in a DetailList. */
export type DetailItem = {
    label: string;
    value?: string | number | null;
    /** Shown on phones only, where the page leaves it out elsewhere. */
    phoneOnly?: boolean;
};

/** One step in a StatusTimeline: the status, when, and who. */
export type TimelineEntry = {
    status: string;
    tone?: StatusTone;
    /** When it happened, as the page should show it. */
    at: string;
    /** A machine-readable time for <time datetime>, ISO 8601. */
    datetime?: string;
    by?: string | null;
    note?: string | null;
};

/** How wide a page's column is: "wide" for tables and lists, "narrow" for forms and settings. */
export type PageWidth = 'wide' | 'narrow';
