<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { LockOpen, Pencil, UserCheck, UserPlus, UserX } from 'lucide-vue-next';
import { computed, h, ref } from 'vue';
import UserLockController from '@/actions/App/Http/Controllers/Admin/UserLockController';
import { DataTable, dataTableColumns } from '@/components/shared/data-table';
import PageHeader from '@/components/shared/PageHeader.vue';
import StatusPill from '@/components/shared/StatusPill.vue';
import { Button } from '@/components/ui/button';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import AddUserDialog from '@/components/users/AddUserDialog.vue';
import EditUserDialog from '@/components/users/EditUserDialog.vue';
import UserStatusDialog from '@/components/users/UserStatusDialog.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { Option } from '@/lib/displayOptions';
import { index } from '@/routes/admin/users';
import type { BreadcrumbItem } from '@/types';
import type { Paginated, TableFacets } from '@/types/table';

type UserRow = {
    id: number;
    name: string;
    username: string;
    // Only sent to people who may edit accounts.
    email: string | null;
    roles: string[];
    // Set while too many wrong passwords keep the user out, like "2:45 PM".
    locked_until: string | null;
    // False on your own account and on the last Super Admin.
    can_change_role: boolean;
    // False once deactivated: the user can't log in until reactivated.
    is_active: boolean;
    // False on your own account and on the last active Super Admin.
    can_deactivate: boolean;
};

defineProps<{
    // Sent after the page opens, so the table shows a skeleton first.
    rows?: Paginated<UserRow>;
    facets?: TableFacets;
    roleOptions: Option<string>[];
    statusOptions: Option<string>[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Users', href: index() }];

// Someone with users.view sees the list, and unlocks accounts with users.unlock; only the Super
// Admin edits, deactivates, resets passwords and changes roles.
const page = usePage();
const canManageUsers = computed(() => page.props.auth.can['users.manage']);
const canUnlock = computed(() => page.props.auth.can['users.unlock']);
const hasRowActions = computed(() => canManageUsers.value || canUnlock.value);

const column = dataTableColumns<UserRow>();

const columns = [
    column.accessor('name', {
        id: 'name',
        enableSorting: true,
        meta: { label: 'Name', mobile: 'title', canHide: false },
        cell: ({ row }) =>
            h('div', { class: 'flex flex-wrap items-center gap-2' }, [
                h('span', { class: 'font-medium' }, row.original.name),
                row.original.locked_until
                    ? h(StatusPill, {
                          label: `Locked until ${row.original.locked_until}`,
                          tone: 'warning',
                      })
                    : null,
            ]),
    }),
    column.accessor('username', {
        id: 'username',
        enableSorting: true,
        meta: { label: 'Username', mobile: 'main' },
    }),
    column.accessor((row) => row.roles.join(', ') || 'No role', {
        id: 'role',
        meta: { label: 'Role', mobile: 'detail', filter: 'faceted' },
        cell: ({ getValue }) =>
            h('span', { class: 'text-muted-foreground' }, String(getValue())),
    }),
    // Values match statusOptions: 1 can log in, 0 is deactivated.
    column.accessor((row) => (row.is_active ? '1' : '0'), {
        id: 'status',
        meta: {
            label: 'Status',
            mobile: 'status',
            filter: 'faceted',
            mobileText: (row: UserRow) => {
                if (!row.is_active) {
                    return 'Deactivated';
                }

                return row.locked_until
                    ? `Locked until ${row.locked_until}`
                    : null;
            },
            mobileTone: (row: UserRow) =>
                row.is_active ? 'warning' : 'neutral',
        },
        cell: ({ row }) =>
            row.original.is_active
                ? h('span', { class: 'text-muted-foreground' }, 'Active')
                : h(StatusPill, { label: 'Deactivated', tone: 'neutral' }),
    }),
];

const addOpen = ref(false);

const editUser = ref<UserRow | null>(null);
const editOpen = ref(false);

function startEdit(user: UserRow): void {
    editUser.value = user;
    editOpen.value = true;
}

const statusUser = ref<UserRow | null>(null);
const statusOpen = ref(false);

function startStatusChange(user: UserRow): void {
    statusUser.value = user;
    statusOpen.value = true;
}

function unlock(user: UserRow): void {
    router.delete(UserLockController.destroy.url(user.id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Users" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-6">
            <PageHeader title="Users">
                <template v-if="canManageUsers" #actions>
                    <Button @click="addOpen = true">
                        <UserPlus />
                        Add User
                    </Button>
                </template>
            </PageHeader>

            <DataTable
                table-key="admin-users"
                caption="Users"
                :columns="columns"
                :rows="rows"
                :facets="facets"
                :filter-options="{ role: roleOptions, status: statusOptions }"
                search-label="Search names and usernames"
                default-sort="name"
                :row-name="(user) => user.name"
                :row-has-actions="
                    (user) =>
                        canManageUsers || (canUnlock && !!user.locked_until)
                "
                empty-title="No users yet"
            >
                <template v-if="hasRowActions" #row-actions="{ row }">
                    <DropdownMenuItem
                        v-if="canUnlock && row.locked_until"
                        class="min-h-11"
                        :data-test="`unlock-${row.username}`"
                        @select="unlock(row)"
                    >
                        <LockOpen />
                        Unlock Account
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        v-if="canManageUsers"
                        class="min-h-11"
                        :data-test="`edit-${row.username}`"
                        @select="startEdit(row)"
                    >
                        <Pencil />
                        Edit User
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        v-if="canManageUsers && !row.is_active"
                        class="min-h-11"
                        :data-test="`reactivate-${row.username}`"
                        @select="startStatusChange(row)"
                    >
                        <UserCheck />
                        Reactivate Account
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        v-else-if="row.can_deactivate"
                        class="min-h-11"
                        :data-test="`deactivate-${row.username}`"
                        @select="startStatusChange(row)"
                    >
                        <UserX />
                        Deactivate Account
                    </DropdownMenuItem>
                </template>
            </DataTable>
        </div>

        <AddUserDialog v-model:open="addOpen" :role-options="roleOptions" />

        <EditUserDialog
            v-model:open="editOpen"
            :user="editUser"
            :role-options="roleOptions"
        />

        <UserStatusDialog v-model:open="statusOpen" :user="statusUser" />
    </AppLayout>
</template>
