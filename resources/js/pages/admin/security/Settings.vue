<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import SecuritySettingController from '@/actions/App/Http/Controllers/Admin/SecuritySettingController';
import FormField from '@/components/shared/FormField.vue';
import PageHeader from '@/components/shared/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

const props = defineProps<{
    session_timeout_minutes: number;
    default_minutes: number;
    min_minutes: number;
    max_minutes: number;
    warning_minutes: number;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Security settings', href: SecuritySettingController.edit() },
];

const form = useForm({
    session_timeout_minutes: props.session_timeout_minutes,
});

function submit(): void {
    form.put(SecuritySettingController.update.url(), { preserveScroll: true });
}
</script>

<template>
    <Head title="Security settings" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex max-w-4xl flex-col gap-10">
            <PageHeader title="Security settings" />

            <form class="flex flex-col gap-4" @submit.prevent="submit">
                <div>
                    <h2 class="text-lg font-semibold">Session timeout</h2>
                    <p class="text-sm text-muted-foreground">
                        Applies to everyone, on every device.
                    </p>
                </div>
                <div class="max-w-xs">
                    <FormField
                        label="Minutes Without Activity"
                        :hint="`From ${min_minutes} to ${max_minutes} minutes.`"
                        :error="form.errors.session_timeout_minutes"
                        v-slot="{ field }"
                    >
                        <Input
                            v-bind="field"
                            v-model.number="form.session_timeout_minutes"
                            type="number"
                            inputmode="numeric"
                            :min="min_minutes"
                            :max="max_minutes"
                            step="1"
                            required
                        />
                    </FormField>
                </div>
                <p class="max-w-2xl text-sm text-muted-foreground">
                    {{ warning_minutes }}
                    {{ warning_minutes === 1 ? 'minute' : 'minutes' }} before
                    the time runs out, a message asks the person whether to stay
                    signed in. Shorter is safer on shared computers.
                </p>
                <div>
                    <Button type="submit" :loading="form.processing">
                        Save Session Timeout
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
