<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { h } from 'vue';
import AuditTrailController from '@/actions/App/Http/Controllers/Admin/AuditTrailController';
import { DataTable, dataTableColumns } from '@/components/shared/data-table';
import PageHeader from '@/components/shared/PageHeader.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDateTime } from '@/lib/dates';
import type { Option } from '@/lib/displayOptions';
import { index, show } from '@/routes/admin/audit-trail';
import type { BreadcrumbItem } from '@/types';
import type { AuditRow } from '@/types/audit';
import type { Paginated, TableFacets } from '@/types/table';

defineProps<{
    // Sent after the page opens, so the table shows a skeleton first.
    rows?: Paginated<AuditRow>;
    facets?: TableFacets;
    /** The one record the list is narrowed to, if any. */
    record: { type: string; name: string } | null;
    userOptions: Option<string>[];
    moduleOptions: Option<string>[];
    eventOptions: Option<string>[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Audit trail', href: index() }];

const FIELDS_SHOWN = 3;

function changed(row: AuditRow): string {
    if (row.is_private) {
        return 'Private';
    }

    // A password reset, for example, keeps no values: its reason says what happened.
    if (row.fields.length === 0) {
        return row.reason ?? '';
    }

    const more = row.fields.length - FIELDS_SHOWN;

    return (
        row.fields.slice(0, FIELDS_SHOWN).join(', ') +
        (more > 0 ? ` and ${more} more` : '')
    );
}

const column = dataTableColumns<AuditRow>();

const columns = [
    column.accessor((row) => formatDateTime(row.at), {
        id: 'date',
        enableSorting: true,
        meta: {
            label: 'When',
            mobile: 'detail',
            filter: 'dateRange',
            canHide: false,
        },
    }),
    column.accessor((row) => row.user ?? 'System', {
        id: 'user',
        meta: { label: 'Who', mobile: 'detail', filter: 'faceted' },
    }),
    column.accessor('event', {
        id: 'event',
        meta: { label: 'Action', mobile: 'main', filter: 'faceted' },
    }),
    column.accessor('record', {
        id: 'name',
        meta: { label: 'Record', mobile: 'title', canHide: false },
        cell: ({ row }) =>
            h('div', [
                h(
                    Link,
                    {
                        href: show(row.original.id),
                        class: 'font-medium hover:underline',
                    },
                    () => row.original.record,
                ),
                h(
                    'div',
                    { class: 'text-sm text-muted-foreground' },
                    row.original.type,
                ),
            ]),
    }),
    column.accessor((row) => changed(row), {
        id: 'fields',
        meta: { label: 'What Changed', mobile: 'detail' },
        cell: ({ row }) =>
            h(
                'span',
                {
                    class: row.original.is_private
                        ? 'text-muted-foreground'
                        : 'whitespace-normal',
                },
                changed(row.original),
            ),
    }),
    column.accessor((row) => row.module ?? '', {
        id: 'module',
        meta: { label: 'Module', mobile: 'hidden', filter: 'faceted' },
    }),
];
</script>

<template>
    <Head title="Audit trail" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-6">
            <PageHeader
                title="Audit trail"
                description="Entries are permanent: nobody can edit or delete them."
            />

            <div
                v-if="record"
                class="flex flex-wrap items-center justify-between gap-3 rounded-lg border bg-card px-4 py-2"
            >
                <p>
                    Only changes to
                    <span class="font-medium">{{ record.name }}</span>
                    <span class="text-muted-foreground">
                        · {{ record.type }}</span
                    >
                </p>
                <Button variant="outline" class="min-h-11" as-child>
                    <Link :href="index()">Show All Records</Link>
                </Button>
            </div>

            <DataTable
                table-key="admin-audit-trail"
                :export-url="
                    (format) => AuditTrailController.export.url(format)
                "
                :row-href="(row) => show(row.id)"
                caption="Audit trail entries"
                :columns="columns"
                :rows="rows"
                :facets="facets"
                :filter-options="{
                    user: userOptions,
                    module: moduleOptions,
                    event: eventOptions,
                }"
                search-label="Search people and records"
                default-sort="-date"
                :only="['rows', 'facets', 'record']"
                :row-name="
                    (row) =>
                        `${row.event}, ${row.record}, ${formatDateTime(row.at)}`
                "
                empty-title="No entries yet"
            />
        </div>
    </AppLayout>
</template>
