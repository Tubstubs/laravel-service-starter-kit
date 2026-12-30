<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, h, ref } from 'vue';
import { toast } from 'vue-sonner';
import RoleController from '@/actions/App/Http/Controllers/Admin/RoleController';
import InputError from '@/components/InputError.vue';
import { DataTable, dataTableColumns } from '@/components/shared/data-table';
import FormField from '@/components/shared/FormField.vue';
import PageHeader from '@/components/shared/PageHeader.vue';
import StatusPill from '@/components/shared/StatusPill.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import { useConfirm } from '@/composables/useConfirm';
import AppLayout from '@/layouts/AppLayout.vue';
import { index } from '@/routes/admin/roles';
import type { BreadcrumbItem } from '@/types';
import type { Paginated, TableFacets } from '@/types/table';

type RoleRow = {
    id: number;
    name: string;
    permissions: string[];
    users_count: number;
    locked: boolean;
};

const props = defineProps<{
    // Sent after the page opens, so the table shows a skeleton first.
    rows?: Paginated<RoleRow>;
    facets?: TableFacets;
    // Every permission a role can be given, with what it lets someone do.
    permissions: { value: string; label: string; area: string }[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Roles', href: index() }];

// Grouped by the part of the app they belong to, in the order the server lists them.
const groups = computed(() => {
    const areas = [
        ...new Set(props.permissions.map((permission) => permission.area)),
    ];

    return areas.map((area) => ({
        label: area,
        items: props.permissions.filter(
            (permission) => permission.area === area,
        ),
    }));
});

function permissionLabel(name: string): string {
    return (
        props.permissions.find((permission) => permission.value === name)
            ?.label ?? name
    );
}

const editing = ref<RoleRow | null>(null);
const formOpen = ref(false);
const form = useForm<{ name: string; permissions: string[] }>({
    name: '',
    permissions: [],
});

function openAdd(): void {
    editing.value = null;
    form.reset();
    form.clearErrors();
    formOpen.value = true;
}

function openEdit(role: RoleRow): void {
    editing.value = role;
    form.clearErrors();
    form.name = role.name;
    form.permissions = [...role.permissions];
    formOpen.value = true;
}

function toggle(permission: string, checked: boolean | 'indeterminate'): void {
    form.permissions =
        checked === true
            ? [...form.permissions, permission]
            : form.permissions.filter((item) => item !== permission);
}

function save(): void {
    const target = editing.value
        ? RoleController.update(String(editing.value.id))
        : RoleController.store();

    form.submit(target, {
        preserveScroll: true,
        onSuccess: () => {
            formOpen.value = false;
        },
    });
}

const column = dataTableColumns<RoleRow>();

const columns = [
    column.accessor('name', {
        id: 'name',
        enableSorting: true,
        meta: { label: 'Role', mobile: 'title', canHide: false },
        cell: ({ row }) =>
            h('span', { class: 'font-medium' }, row.original.name),
    }),
    column.accessor(
        (row) =>
            row.locked
                ? 'Everything'
                : row.permissions.map(permissionLabel).join(' · ') ||
                  'Nothing yet',
        {
            id: 'can_do',
            meta: { label: 'Can Do', mobile: 'main' },
            cell: ({ getValue }) =>
                h(
                    'span',
                    { class: 'whitespace-normal text-muted-foreground' },
                    String(getValue()),
                ),
        },
    ),
    column.accessor('users_count', {
        id: 'people',
        enableSorting: true,
        meta: {
            label: 'People',
            mobile: 'detail',
            mobileText: (row: RoleRow) =>
                row.users_count === 1
                    ? '1 person'
                    : `${row.users_count} people`,
        },
        cell: ({ row }) =>
            h(
                'span',
                { class: 'tabular-nums' },
                String(row.original.users_count),
            ),
    }),
    column.accessor((row) => (row.locked ? 'locked' : ''), {
        id: 'state',
        meta: {
            label: 'State',
            mobile: 'status',
            canHide: false,
            mobileText: (row: RoleRow) => (row.locked ? 'Locked' : null),
        },
        cell: ({ row }) =>
            row.original.locked
                ? h(StatusPill, { label: 'Locked', tone: 'neutral' })
                : null,
    }),
];

const { confirm } = useConfirm();

async function askDelete(role: RoleRow): Promise<void> {
    const confirmed = await confirm({
        title: `Delete the ${role.name} role?`,
        description: 'Only a role with no people in it can be deleted.',
        confirmLabel: 'Delete Role',
        destructive: true,
    });

    if (confirmed) {
        router.visit(RoleController.destroy(String(role.id)), {
            preserveScroll: true,
            onError: (errors) => {
                if (errors.role) {
                    toast.error(errors.role);
                }
            },
        });
    }
}
</script>

<template>
    <Head title="Roles" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-6">
            <PageHeader title="Roles">
                <template #actions>
                    <Button data-test="add-role" @click="openAdd">
                        <Plus />
                        Add Role
                    </Button>
                </template>
            </PageHeader>

            <DataTable
                table-key="roles"
                caption="Roles"
                :columns="columns"
                :rows="rows"
                :facets="facets"
                search-label="Search roles"
                default-sort="name"
                :row-name="(role) => role.name"
                :row-has-actions="(role) => !role.locked"
                empty-title="No roles yet"
            >
                <template #row-actions="{ row }">
                    <DropdownMenuItem
                        class="min-h-11"
                        :data-test="`edit-role-${row.id}`"
                        @select="openEdit(row)"
                    >
                        <Pencil />
                        Edit Role
                    </DropdownMenuItem>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem
                        class="min-h-11"
                        variant="destructive"
                        @select="askDelete(row)"
                    >
                        <Trash2 />
                        Delete Role
                    </DropdownMenuItem>
                </template>
            </DataTable>
        </div>

        <Dialog v-model:open="formOpen">
            <DialogContent class="max-h-[calc(100svh-2rem)] overflow-y-auto">
                <form class="space-y-6" @submit.prevent="save">
                    <DialogHeader>
                        <DialogTitle>
                            {{ editing ? `Edit ${editing.name}` : 'Add role' }}
                        </DialogTitle>
                        <DialogDescription>
                            Tick what people with this role can do. Changes
                            apply the next time they open a page.
                        </DialogDescription>
                    </DialogHeader>

                    <FormField
                        label="Name"
                        :error="form.errors.name"
                        v-slot="{ field }"
                    >
                        <Input v-bind="field" v-model="form.name" required />
                    </FormField>

                    <fieldset
                        v-for="group in groups"
                        :key="group.label"
                        class="grid gap-3"
                    >
                        <legend class="mb-2 text-sm font-medium">
                            {{ group.label }}
                        </legend>
                        <div
                            v-for="permission in group.items"
                            :key="permission.value"
                            class="flex items-center gap-2"
                        >
                            <Checkbox
                                :id="`permission-${permission.value}`"
                                :model-value="
                                    form.permissions.includes(permission.value)
                                "
                                @update:model-value="
                                    toggle(permission.value, $event)
                                "
                            />
                            <Label :for="`permission-${permission.value}`">
                                {{ permission.label }}
                            </Label>
                        </div>
                    </fieldset>
                    <InputError :message="form.errors.permissions" />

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
                            {{ editing ? 'Save Changes' : 'Add Role' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
