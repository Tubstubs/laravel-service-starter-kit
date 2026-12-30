<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, h, ref } from 'vue';
import CategoryController from '@/actions/App/Http/Controllers/CategoryController';
import { DataTable, dataTableColumns } from '@/components/shared/data-table';
import EntryButton from '@/components/shared/EntryButton.vue';
import EntryDetailsSheet from '@/components/shared/EntryDetailsSheet.vue';
import FormField from '@/components/shared/FormField.vue';
import PageHeader from '@/components/shared/PageHeader.vue';
import StatusPill from '@/components/shared/StatusPill.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenuItem,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { useConfirm } from '@/composables/useConfirm';
import { useEntryPanel } from '@/composables/useEntryPanel';
import AppLayout from '@/layouts/AppLayout.vue';
import type { Option } from '@/lib/displayOptions';
import { index } from '@/routes/categories';
import type { BreadcrumbItem } from '@/types';
import type { Paginated, TableFacets } from '@/types/table';
import type { DetailItem } from '@/types/ui';

/*
 * Example module page. It shows the patterns to copy: a data table whose search, filters,
 * sort, paging and export run on the server, a side panel for one row, one dialog for add and edit, and a confirm before delete.
 */

type CategoryRow = {
    id: number;
    name: string;
    description: string | null;
    is_active: boolean;
};

defineProps<{
    // Sent after the page opens, so the table shows a skeleton first.
    rows?: Paginated<CategoryRow>;
    facets?: TableFacets;
    statusOptions: Option<string>[];
    canManage: boolean;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Categories', href: index() }];

// A row opens a read-only side panel, because a category has no page of its own.
const {
    open: panelOpen,
    entry: panelEntry,
    show: showPanel,
} = useEntryPanel<CategoryRow>();

const panelItems = computed<DetailItem[]>(() => [
    { label: 'Description', value: panelEntry.value?.description },
    {
        label: 'Status',
        value: panelEntry.value?.is_active ? 'Active' : 'Inactive',
    },
]);

const column = dataTableColumns<CategoryRow>();

const columns = [
    column.accessor('name', {
        id: 'name',
        enableSorting: true,
        meta: { label: 'Category', mobile: 'title', canHide: false },
        cell: ({ row }) =>
            h(
                EntryButton,
                { onOpen: () => showPanel(row.original) },
                () => row.original.name,
            ),
    }),
    column.accessor((row) => row.description ?? '', {
        id: 'description',
        meta: { label: 'Description', mobile: 'main' },
        cell: ({ getValue }) =>
            getValue()
                ? h('span', String(getValue()))
                : h('span', { class: 'text-muted-foreground' }, 'Not set'),
    }),
    // Values match statusOptions: 1 is active, 0 is inactive.
    column.accessor((row) => (row.is_active ? '1' : '0'), {
        id: 'status',
        meta: {
            label: 'Status',
            mobile: 'status',
            filter: 'faceted',
            mobileText: (row: CategoryRow) =>
                row.is_active ? null : 'Inactive',
        },
        cell: ({ row }) =>
            row.original.is_active
                ? h('span', { class: 'text-muted-foreground' }, 'Active')
                : h(StatusPill, { label: 'Inactive', tone: 'neutral' }),
    }),
];

// Add and edit share one dialog: `editing` is null when adding.
const editing = ref<CategoryRow | null>(null);
const formOpen = ref(false);
const form = useForm({ name: '', description: '', is_active: true });

function openAdd(): void {
    editing.value = null;
    form.reset();
    form.clearErrors();
    formOpen.value = true;
}

function openEdit(category: CategoryRow): void {
    editing.value = category;
    form.clearErrors();
    form.name = category.name;
    form.description = category.description ?? '';
    form.is_active = category.is_active;
    formOpen.value = true;
}

function save(): void {
    const target = editing.value
        ? CategoryController.update(editing.value.id)
        : CategoryController.store();

    form.submit(target, {
        preserveScroll: true,
        onSuccess: () => {
            formOpen.value = false;
        },
    });
}

const { confirm } = useConfirm();

async function askDelete(category: CategoryRow): Promise<void> {
    const confirmed = await confirm({
        title: `Delete ${category.name}?`,
        description:
            "This can't be undone. Mark it inactive instead if you may need it again.",
        confirmLabel: 'Delete Category',
        destructive: true,
    });

    if (confirmed) {
        router.visit(CategoryController.destroy(category.id), {
            preserveScroll: true,
        });
    }
}
</script>

<template>
    <Head title="Categories" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-6 p-8">
            <PageHeader title="Categories">
                <template v-if="canManage" #actions>
                    <Button data-test="add-category" @click="openAdd">
                        <Plus />
                        Add Category
                    </Button>
                </template>
            </PageHeader>

            <DataTable
                table-key="categories"
                :export-url="(format) => CategoryController.export.url(format)"
                :row-open="showPanel"
                caption="Categories"
                :columns="columns"
                :rows="rows"
                :facets="facets"
                :filter-options="{ status: statusOptions }"
                search-label="Search names and descriptions"
                default-sort="name"
                :row-name="(category) => category.name"
                :row-has-actions="() => canManage"
                empty-title="No categories yet"
            >
                <template v-if="canManage" #row-actions="{ row }">
                    <DropdownMenuItem
                        class="min-h-11"
                        :data-test="`edit-${row.id}`"
                        @select="openEdit(row)"
                    >
                        <Pencil />
                        Edit Category
                    </DropdownMenuItem>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem
                        class="min-h-11"
                        variant="destructive"
                        :data-test="`delete-${row.id}`"
                        @select="askDelete(row)"
                    >
                        <Trash2 />
                        Delete Category
                    </DropdownMenuItem>
                </template>
            </DataTable>
        </div>

        <EntryDetailsSheet
            v-if="panelEntry"
            v-model:open="panelOpen"
            :title="panelEntry.name"
            :items="panelItems"
            :can-edit="canManage"
            edit-label="Edit Category"
            @edit="openEdit(panelEntry)"
        />

        <Dialog v-model:open="formOpen">
            <DialogContent>
                <form class="space-y-6" @submit.prevent="save">
                    <DialogHeader>
                        <DialogTitle>
                            {{
                                editing
                                    ? `Edit ${editing.name}`
                                    : 'Add category'
                            }}
                        </DialogTitle>
                        <DialogDescription class="sr-only">
                            Fill in the category's details.
                        </DialogDescription>
                    </DialogHeader>

                    <FormField
                        label="Name"
                        :error="form.errors.name"
                        v-slot="{ field }"
                    >
                        <Input v-bind="field" v-model="form.name" required />
                    </FormField>

                    <FormField
                        label="Description (Optional)"
                        :error="form.errors.description"
                        v-slot="{ field }"
                    >
                        <Textarea
                            v-bind="field"
                            v-model="form.description"
                            rows="3"
                        />
                    </FormField>

                    <div class="flex items-center gap-2">
                        <Switch id="category_active" v-model="form.is_active" />
                        <Label for="category_active">Active</Label>
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="ghost"
                            @click="formOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button
                            :disabled="!form.name"
                            :loading="form.processing"
                        >
                            {{ editing ? 'Save Changes' : 'Add Category' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
