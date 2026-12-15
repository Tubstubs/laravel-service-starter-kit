import type {
    Appearance,
    Contrast,
    Motion,
    TextSize,
    ThemeColor,
} from '@/types';

export type Option<T extends string> = { value: T; label: string };

// The choices on Settings > Appearance and in the user menu.
export const appearances: Option<Appearance>[] = [
    { value: 'system', label: 'System' },
    { value: 'light', label: 'Light' },
    { value: 'dark', label: 'Dark' },
];

export const textSizes: Option<TextSize>[] = [
    { value: 'default', label: 'Default' },
    { value: 'large', label: 'Large' },
    { value: 'larger', label: 'Larger' },
];

export const contrasts: Option<Contrast>[] = [
    { value: 'system', label: 'System' },
    { value: 'standard', label: 'Standard' },
    { value: 'high', label: 'High' },
];

export const motions: Option<Motion>[] = [
    { value: 'system', label: 'System' },
    { value: 'full', label: 'Full' },
    { value: 'reduced', label: 'Reduced' },
];

export const themeColors: Option<ThemeColor>[] = [
    { value: 'blue', label: 'Blue' },
    { value: 'teal', label: 'Teal' },
    { value: 'plum', label: 'Plum' },
    { value: 'graphite', label: 'Graphite' },
    { value: 'violet', label: 'Violet' },
    { value: 'ocean', label: 'Ocean' },
    { value: 'cocoa', label: 'Cocoa' },
    { value: 'forest', label: 'Forest' },
];
