<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    DropdownMenuItem,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
} from '@/components/ui/dropdown-menu';
import { useDisplaySettings } from '@/composables/useDisplaySettings';
import { appearances, contrasts, textSizes } from '@/lib/displayOptions';
import { edit } from '@/routes/appearance';
import type { DisplaySettings } from '@/types';

const { settings, updateSettings } = useDisplaySettings();

const groups = [
    { key: 'appearance', label: 'Theme', options: appearances },
    { key: 'text_size', label: 'Text Size', options: textSizes },
    { key: 'contrast', label: 'Contrast', options: contrasts },
] as const;

const save = (key: keyof DisplaySettings, value: unknown) =>
    updateSettings({ [key]: value } as Partial<DisplaySettings>);
</script>

<template>
    <!-- Menu radio items, so the arrow keys reach them like the rest of the menu. -->
    <div class="space-y-2 px-2 py-1.5">
        <div v-for="group in groups" :key="group.key">
            <p
                :id="`menu-${group.key}`"
                class="mb-1 text-xs text-muted-foreground"
            >
                {{ group.label }}
            </p>
            <DropdownMenuRadioGroup
                class="grid grid-cols-3 gap-0.5 rounded-md bg-muted p-0.5"
                :aria-labelledby="`menu-${group.key}`"
                :model-value="settings[group.key]"
                @update:model-value="save(group.key, $event)"
            >
                <!-- prevent: the menu stays open, so you can see the change and pick again -->
                <DropdownMenuRadioItem
                    v-for="option in group.options"
                    :key="option.value"
                    :value="option.value"
                    class="cursor-pointer justify-center border border-transparent px-1 py-1 text-xs text-muted-foreground focus:ring-2 focus:ring-ring data-[state=checked]:border-input data-[state=checked]:bg-card data-[state=checked]:font-medium data-[state=checked]:text-foreground [&>span:first-child]:hidden"
                    @select.prevent
                >
                    {{ option.label }}
                </DropdownMenuRadioItem>
            </DropdownMenuRadioGroup>
        </div>
    </div>
    <DropdownMenuItem :as-child="true">
        <Link class="block w-full cursor-pointer" :href="edit()">
            All Display Settings
        </Link>
    </DropdownMenuItem>
</template>
