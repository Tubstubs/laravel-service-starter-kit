import { router } from '@inertiajs/vue3';
import type { Ref } from 'vue';
import { readonly, ref } from 'vue';
import { update as updateThemeColor } from '@/routes/admin/theme-color';
import { update as updateAppearance } from '@/routes/appearance';
import type { DisplaySettings, ThemeColor } from '@/types';

type DisplayProps = {
    auth: { user: { id: number } | null };
    display: DisplaySettings;
    themeColor: ThemeColor;
};

export type UseDisplaySettingsReturn = {
    settings: Readonly<Ref<DisplaySettings>>;
    themeColor: Readonly<Ref<ThemeColor>>;
    updateSettings: (changes: Partial<DisplaySettings>) => void;
    resetSettings: () => void;
    changeThemeColor: (color: ThemeColor) => void;
};

const deviceSettings: DisplaySettings = {
    appearance: 'system',
    text_size: 'default',
    contrast: 'system',
    motion: 'system',
};

// One shared copy for the whole app, so the user menu and the settings page always agree.
const settings = ref<DisplaySettings>({ ...deviceSettings });
const themeColor = ref<ThemeColor>('blue');

const deviceHas = (query: string): boolean => window.matchMedia(query).matches;

// Put the settings on <html>. app.blade.php writes the same markers on the first page load.
function applySettings(): void {
    const root = document.documentElement;
    const { appearance, text_size, contrast, motion } = settings.value;

    root.classList.toggle(
        'dark',
        appearance === 'system'
            ? deviceHas('(prefers-color-scheme: dark)')
            : appearance === 'dark',
    );
    root.classList.toggle(
        'high-contrast',
        contrast === 'system'
            ? deviceHas('(prefers-contrast: more)')
            : contrast === 'high',
    );
    root.classList.toggle(
        'reduce-motion',
        motion === 'system'
            ? deviceHas('(prefers-reduced-motion: reduce)')
            : motion === 'reduced',
    );
    root.dataset.textSize = text_size;
    root.dataset.themeColor = themeColor.value;
}

function readProps(props: DisplayProps): void {
    settings.value = { ...props.display };
    themeColor.value = props.themeColor;
    applySettings();
}

export function initializeDisplaySettings(pageProps: object): void {
    const firstProps = pageProps as DisplayProps;
    let userId = firstProps.auth.user?.id;

    readProps(firstProps);

    // Follow the device while a setting is on "System".
    [
        '(prefers-color-scheme: dark)',
        '(prefers-contrast: more)',
        '(prefers-reduced-motion: reduce)',
    ].forEach((query) =>
        window.matchMedia(query).addEventListener('change', applySettings),
    );

    // Logging in doesn't reload the page, so switch to that person's settings here. Other visits
    // are ignored: a page kept from earlier (Back button, prefetch) can hold old settings.
    router.on('success', (event) => {
        const props = event.detail.page.props as unknown as DisplayProps;
        const newUserId = props.auth.user?.id;

        if (newUserId !== userId) {
            userId = newUserId;
            readProps(props);
        }
    });
}

export function useDisplaySettings(): UseDisplaySettingsReturn {
    // Show the change at once, then save it. All four are sent so the last click always wins.
    function updateSettings(changes: Partial<DisplaySettings>): void {
        const previous = settings.value;

        settings.value = { ...previous, ...changes };
        applySettings();

        router.put(updateAppearance.url(), settings.value, {
            only: ['display'],
            preserveScroll: true,
            preserveState: true,
            onError: () => {
                settings.value = previous;
                applySettings();
            },
        });
    }

    function changeThemeColor(color: ThemeColor): void {
        const previous = themeColor.value;

        themeColor.value = color;
        applySettings();

        router.put(
            updateThemeColor.url(),
            { theme_color: color },
            {
                only: ['themeColor'],
                preserveScroll: true,
                preserveState: true,
                onError: () => {
                    themeColor.value = previous;
                    applySettings();
                },
            },
        );
    }

    return {
        settings: readonly(settings) as Readonly<Ref<DisplaySettings>>,
        themeColor: readonly(themeColor) as Readonly<Ref<ThemeColor>>,
        updateSettings,
        resetSettings: () => updateSettings(deviceSettings),
        changeThemeColor,
    };
}
