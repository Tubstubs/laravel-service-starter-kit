<script setup lang="ts">
import { useDisplaySettings } from '@/composables/useDisplaySettings';
import { themeColors } from '@/lib/displayOptions';

const { themeColor, changeThemeColor } = useDisplaySettings();
</script>

<template>
    <fieldset aria-describedby="theme-color-description">
        <legend class="text-sm font-medium">Theme color</legend>
        <p
            id="theme-color-description"
            class="mt-0.5 text-sm text-muted-foreground"
        >
            Used on main buttons, the logo and focus outlines. Everyone in the
            app sees this color, and so does the login page. People who have the
            app open see it after they reload.
        </p>
        <div class="mt-3 grid max-w-md grid-cols-2 gap-2 sm:grid-cols-4">
            <label
                v-for="color in themeColors"
                :key="color.value"
                class="flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border bg-card px-3 text-sm transition-colors hover:bg-accent has-checked:border-foreground has-checked:font-medium has-checked:ring-1 has-checked:ring-foreground has-focus-visible:ring-2 has-focus-visible:ring-ring"
            >
                <input
                    type="radio"
                    class="sr-only"
                    name="theme-color"
                    :value="color.value"
                    :checked="color.value === themeColor"
                    @change="changeThemeColor(color.value)"
                />
                <span
                    :data-theme-color="color.value"
                    aria-hidden="true"
                    class="size-4 shrink-0 rounded-full bg-primary"
                />
                {{ color.label }}
            </label>
        </div>
    </fieldset>
</template>
