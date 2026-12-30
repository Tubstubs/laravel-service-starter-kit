<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import DetailList from '@/components/shared/DetailList.vue';
import EmptyState from '@/components/shared/EmptyState.vue';
import PageHeader from '@/components/shared/PageHeader.vue';
import { Button } from '@/components/ui/button';
import {
    Table,
    TableBody,
    TableCaption,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDateTime } from '@/lib/dates';
import { index, show } from '@/routes/admin/audit-trail';
import type { BreadcrumbItem } from '@/types';
import type { AuditEntry } from '@/types/audit';
import type { DetailItem } from '@/types/ui';

const props = defineProps<{ entry: AuditEntry }>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Audit trail', href: index() },
    { title: props.entry.record, href: show(props.entry.id) },
]);

const details = computed<DetailItem[]>(() => [
    { label: 'Who', value: props.entry.user ?? 'System' },
    { label: 'When', value: formatDateTime(props.entry.at) },
    { label: 'Action', value: props.entry.event },
    ...(props.entry.module
        ? [{ label: 'Module', value: props.entry.module }]
        : []),
    ...(props.entry.reason
        ? [{ label: 'Reason', value: props.entry.reason }]
        : []),
    ...(props.entry.ip_address
        ? [{ label: 'IP Address', value: props.entry.ip_address }]
        : []),
]);
</script>

<template>
    <Head title="Audit trail entry" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex max-w-4xl flex-col gap-8">
            <PageHeader :title="entry.record" :description="entry.type">
                <template #actions>
                    <Button variant="outline" class="min-h-11" as-child>
                        <Link
                            :href="
                                index({
                                    query: {
                                        'filter[record]': entry.record_key,
                                    },
                                })
                            "
                        >
                            All Changes to This Record
                        </Link>
                    </Button>
                </template>
            </PageHeader>

            <DetailList :items="details" />

            <section class="flex flex-col gap-3">
                <h2 class="text-lg font-semibold">What changed</h2>

                <p v-if="entry.is_private" class="text-muted-foreground">
                    You can't see what changed, because you can't open this part
                    of the app.
                </p>
                <template v-else>
                    <div
                        v-if="entry.changes.length > 0"
                        class="overflow-hidden rounded-lg border bg-card"
                    >
                        <Table>
                            <TableCaption class="sr-only">
                                Old and new values
                            </TableCaption>
                            <TableHeader>
                                <TableRow class="hover:bg-transparent">
                                    <TableHead scope="col">Field</TableHead>
                                    <TableHead v-if="entry.has_old" scope="col">
                                        Old Value
                                    </TableHead>
                                    <TableHead v-if="entry.has_new" scope="col">
                                        New Value
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow
                                    v-for="change in entry.changes"
                                    :key="change.label"
                                    class="align-top"
                                >
                                    <TableHead
                                        scope="row"
                                        class="h-auto py-3 align-top font-medium"
                                    >
                                        {{ change.label }}
                                    </TableHead>
                                    <TableCell
                                        v-if="entry.has_old"
                                        class="py-3 align-top break-words whitespace-pre-wrap text-muted-foreground"
                                        >{{
                                            change.old ?? 'Not set'
                                        }}</TableCell
                                    >
                                    <TableCell
                                        v-if="entry.has_new"
                                        class="py-3 align-top break-words whitespace-pre-wrap"
                                        >{{
                                            change.new ?? 'Not set'
                                        }}</TableCell
                                    >
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>
                    <EmptyState
                        v-else
                        title="No values were kept for this entry"
                    />
                </template>
            </section>
        </div>
    </AppLayout>
</template>
