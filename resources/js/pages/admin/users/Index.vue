<script setup lang="ts">
import { Deferred, Form, Head } from '@inertiajs/vue3';
import { KeyRound, RefreshCw } from 'lucide-vue-next';
import { ref } from 'vue';
import UserPasswordController from '@/actions/App/Http/Controllers/Admin/UserPasswordController';
import InputError from '@/components/InputError.vue';
import TableSkeleton from '@/components/skeletons/TableSkeleton.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import AppLayout from '@/layouts/AppLayout.vue';
import { generatePassword } from '@/lib/generatePassword';
import { index } from '@/routes/admin/users';
import type { BreadcrumbItem } from '@/types';

type UserRow = {
    id: number;
    name: string;
    username: string;
    email: string | null;
    roles: string[];
};

defineProps<{
    // Sent after the page opens, so the table shows a skeleton first.
    users?: UserRow[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Users', href: index() }];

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
            <div class="flex flex-col gap-2">
                <h1 class="text-3xl font-bold tracking-tight">Users</h1>
                <p class="text-muted-foreground">
                    Everyone who can log in. Reset a password when someone is
                    locked out.
                </p>
            </div>

            <Deferred data="users">
                <template #fallback>
                    <TableSkeleton :rows="6" label="Loading users" />
                </template>

                <div class="rounded-lg border bg-card">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Name</TableHead>
                                <TableHead>Username</TableHead>
                                <TableHead>Role</TableHead>
                                <TableHead class="sr-only">Actions</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="user in users" :key="user.id">
                                <TableCell>
                                    <div class="font-medium">
                                        {{ user.name }}
                                    </div>
                                    <div
                                        v-if="user.email"
                                        class="text-sm text-muted-foreground"
                                    >
                                        {{ user.email }}
                                    </div>
                                </TableCell>
                                <TableCell>{{ user.username }}</TableCell>
                                <TableCell class="text-muted-foreground">
                                    {{ user.roles.join(', ') || 'No role' }}
                                </TableCell>
                                <TableCell class="text-right">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        :data-test="`reset-password-${user.username}`"
                                        @click="startReset(user)"
                                    >
                                        <KeyRound />
                                        Reset password
                                    </Button>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </div>
            </Deferred>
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
                            Type a new password or generate one. Give it to
                            {{ selected.name }} in person, not by chat. They can
                            change it later in Settings.
                        </DialogDescription>
                    </DialogHeader>

                    <div class="grid gap-2">
                        <Label for="new_password">New password</Label>
                        <div class="flex gap-2">
                            <Input
                                id="new_password"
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
                        <InputError :message="errors.password" />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="ghost"
                            @click="open = false"
                        >
                            Cancel
                        </Button>
                        <Button :disabled="!password" :loading="processing">
                            Save password
                        </Button>
                    </DialogFooter>
                </Form>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
