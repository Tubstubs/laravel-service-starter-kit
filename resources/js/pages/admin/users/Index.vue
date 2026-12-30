<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { KeyRound, RefreshCw } from 'lucide-vue-next';
import { h, ref } from 'vue';
import UserPasswordController from '@/actions/App/Http/Controllers/Admin/UserPasswordController';
import { DataTable, dataTableColumns } from '@/components/shared/data-table';
import FormField from '@/components/shared/FormField.vue';
import PageHeader from '@/components/shared/PageHeader.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { generatePassword } from '@/lib/generatePassword';
import { index } from '@/routes/admin/users';
import type { BreadcrumbItem } from '@/types';
import type { Paginated, TableFacets } from '@/types/table';

type UserRow = {
    id: number;
    name: string;
    username: string;
    email: string | null;
    roles: string[];
};

defineProps<{
    // Sent after the page opens, so the table shows a skeleton first.
    rows?: Paginated<UserRow>;
    facets?: TableFacets;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Users', href: index() }];

const column = dataTableColumns<UserRow>();

const columns = [
    column.accessor('name', {
        id: 'name',
        enableSorting: true,
        meta: { label: 'Name', mobile: 'title', canHide: false },
        cell: ({ row }) =>
            h('span', { class: 'font-medium' }, row.original.name),
    }),
    column.accessor('username', {
        id: 'username',
        enableSorting: true,
        meta: { label: 'Username', mobile: 'main' },
    }),
    column.accessor((row) => row.roles.join(', '), {
        id: 'role',
        meta: { label: 'Role', mobile: 'detail' },
        cell: ({ getValue }) =>
            h(
                'span',
                { class: 'text-muted-foreground' },
                String(getValue() || 'No role'),
            ),
    }),
];

const selected = ref<UserRow | null>(null);
const open = ref(false);
const password = ref('');

function startReset(user: UserRow): void {
    selected.value = user;
    password.value = '';
    open.value = true;
}

function fillGenerated(): void {
    password.value = generatePassword();
}
</script>

<template>
    <Head title="Users" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-6 p-8">
            <PageHeader title="Users" />

            <DataTable
                table-key="users"
                caption="Users"
                :columns="columns"
                :rows="rows"
                :facets="facets"
                search-label="Search names and usernames"
                default-sort="name"
                :row-name="(user) => user.name"
                empty-title="No users yet"
            >
                <template #row-actions="{ row }">
                    <DropdownMenuItem
                        class="min-h-11"
                        :data-test="`reset-password-${row.username}`"
                        @select="startReset(row)"
                    >
                        <KeyRound />
                        Reset Password
                    </DropdownMenuItem>
                </template>
            </DataTable>
        </div>

        <Dialog v-model:open="open">
            <DialogContent v-if="selected">
                <Form
                    v-bind="UserPasswordController.update.form(selected.id)"
                    :options="{ preserveScroll: true }"
                    class="space-y-6"
                    @success="open = false"
                    v-slot="{ errors, processing }"
                >
                    <DialogHeader>
                        <DialogTitle>
                            Reset password for {{ selected.name }}
                        </DialogTitle>
                        <DialogDescription>
                            Give the new password to {{ selected.name }} in
                            person, not by chat.
                        </DialogDescription>
                    </DialogHeader>

                    <FormField
                        label="New Password"
                        :error="errors.password"
                        v-slot="{ field }"
                    >
                        <div class="flex gap-2">
                            <Input
                                v-bind="field"
                                v-model="password"
                                name="password"
                                type="text"
                                autocomplete="off"
                                spellcheck="false"
                                placeholder="New password"
                            />
                            <Button
                                type="button"
                                variant="outline"
                                @click="fillGenerated"
                            >
                                <RefreshCw />
                                Generate
                            </Button>
                        </div>
                    </FormField>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="ghost"
                            @click="open = false"
                        >
                            Cancel
                        </Button>
                        <Button :disabled="!password" :loading="processing">
                            Save Password
                        </Button>
                    </DialogFooter>
                </Form>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
