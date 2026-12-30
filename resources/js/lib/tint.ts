/**
 * Tints a row or cell with a color saved in the database, like a status color.
 * Bind it with v-bind; the `tinted` class in app.css keeps the text readable in both themes.
 */
export function tint(color: string | null | undefined): {
    class?: string;
    style?: Record<string, string>;
} {
    return color ? { class: 'tinted', style: { '--tint': color } } : {};
}
