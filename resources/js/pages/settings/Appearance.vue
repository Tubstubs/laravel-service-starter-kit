<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import SegmentedControl from '@/components/SegmentedControl.vue';
import { Button } from '@/components/ui/button';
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

const { settings, updateSettings, resetSettings } = useDisplaySettings();
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head title="Appearance settings" />

        <SettingsLayout
            title="Appearance"
            description="Changes save as you pick them. System follows this device."
        >
            <div class="space-y-8">
                <SegmentedControl
                    label="Theme"
                    :options="appearances"
                    :model-value="settings.appearance"
                    @update:model-value="updateSettings({ appearance: $event })"
                />

                <SegmentedControl
                    label="Text Size"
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
                    Use This Device's Settings
                </Button>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
