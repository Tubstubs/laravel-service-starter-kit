<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import SegmentedControl from '@/components/SegmentedControl.vue';
import ThemeColorPicker from '@/components/ThemeColorPicker.vue';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { useDisplaySettings } from '@/composables/useDisplaySettings';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import {
    appearances,
    contrasts,
    motions,
    textSizes,
} from '@/lib/displayOptions';
import { edit } from '@/routes/appearance';
import type { BreadcrumbItem } from '@/types';

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Appearance settings',
        href: edit(),
    },
];

const page = usePage();
const canChangeThemeColor = computed(
    () => page.props.auth.can['app-settings.manage'],
);

const { settings, updateSettings, resetSettings } = useDisplaySettings();
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head title="Appearance settings" />

        <h1 class="sr-only">Appearance settings</h1>

        <SettingsLayout>
            <div class="space-y-8">
                <Heading
                    variant="small"
                    title="Appearance"
                    description="Changes save as you pick them and follow your account to any device. System uses this device's own setting."
                />

                <SegmentedControl
                    label="Theme"
                    description="Light or dark screens."
                    :options="appearances"
                    :model-value="settings.appearance"
                    @update:model-value="updateSettings({ appearance: $event })"
                />

                <SegmentedControl
                    label="Text size"
                    description="Makes all text and spacing larger."
                    :options="textSizes"
                    :model-value="settings.text_size"
                    @update:model-value="updateSettings({ text_size: $event })"
                />

                <SegmentedControl
                    label="Contrast"
                    description="High makes text, lines and focus outlines stand out more."
                    :options="contrasts"
                    :model-value="settings.contrast"
                    @update:model-value="updateSettings({ contrast: $event })"
                />

                <SegmentedControl
                    label="Motion"
                    description="Reduced turns off sliding and fading effects."
                    :options="motions"
                    :model-value="settings.motion"
                    @update:model-value="updateSettings({ motion: $event })"
                />

                <Button variant="outline" @click="resetSettings">
                    Use this device's settings
                </Button>
            </div>

            <template v-if="canChangeThemeColor">
                <Separator />
                <ThemeColorPicker />
            </template>
        </SettingsLayout>
    </AppLayout>
</template>
