<script setup lang="ts">
import { Deferred, Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Lock, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import RoleController from '@/actions/App/Http/Controllers/Admin/RoleController';
import InputError from '@/components/InputError.vue';
import TableSkeleton from '@/components/skeletons/TableSkeleton.vue';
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
import { index } from '@/routes/admin/roles';
import type { BreadcrumbItem } from '@/types';

type RoleRow = {
    id: number;
    name: string;
    permissions: string[];
    users_count: number;
    locked: boolean;
};

const props = defineProps<{
    // Sent after the page opens, so the table shows a skeleton first.
    roles?: RoleRow[];
    // Every permission a role can be given, like "categories.view".
    permissions: string[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Roles', href: index() }];

// Group "categories.view" and "categories.manage" under "Categories".
const groups = computed(() => {
    const map = new Map<string, string[]>();

    for (const permission of props.permissions) {
        const module = permission.split('.')[0];
        map.set(module, [...(map.get(module) ?? []), permission]);
    }

    return [...map.entries()].map(([module, items]) => ({
        label: (module.charAt(0).toUpperCase() + module.slice(1)).replaceAll(
            '-',
            ' ',
        ),
        items,
    }));
});

function actionLabel(permission: string): string {
    return permission.split('.').slice(1).join(' ');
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

const page = usePage();
const deleteError = computed(() => page.props.errors?.role);

const deleting = ref<RoleRow | null>(null);
const deleteOpen = ref(false);
const deleteProcessing = ref(false);

function askDelete(role: RoleRow): void {
    deleting.value = role;
    deleteOpen.value = true;
}

function confirmDelete(): void {
    if (!deleting.value) {
        return;
    }

    router.visit(RoleController.destroy(String(deleting.value.id)), {
        preserveScroll: true,
        onStart: () => (deleteProcessing.value = true),
        onFinish: () => (deleteProcessing.value = false),
        onSuccess: () => (deleteOpen.value = false),
    });
}
</script>

<template>
    <Head title="Roles" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-6 p-8">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="flex flex-col gap-2">
                    <h1 class="text-3xl font-bold tracking-tight">Roles</h1>
                    <p class="text-muted-foreground">
                        What each role can open and change. The Super Admin can
                        do everything and can't be edited.
                    </p>
                </div>

                <Button data-test="add-role" @click="openAdd">
                    <Plus />
                    Add role
                </Button>
            </div>

            <Deferred data="roles">
                <template #fallback>
                    <TableSkeleton :rows="3" label="Loading roles" />
                </template>

                <div class="rounded-lg border bg-card">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Role</TableHead>
                                <TableHead>Can do</TableHead>
                                <TableHead>People</TableHead>
                                <TableHead class="sr-only">Actions</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="role in roles" :key="role.id">
                                <TableCell class="font-medium">
                                    {{ role.name }}
                                </TableCell>
                                <TableCell class="text-muted-foreground">
                                    <template v-if="role.locked">
                                        Everything
                                    </template>
                                    <template v-else>
                                        {{
                                            role.permissions.join(', ') ||
                                            'Nothing yet'
                                        }}
                                    </template>
                                </TableCell>
                                <TableCell>{{ role.users_count }}</TableCell>
                                <TableCell class="text-right">
                                    <span
                                        v-if="role.locked"
                                        class="inline-flex items-center gap-1 text-sm text-muted-foreground"
                                    >
                                        <Lock class="size-4" />
                                        Locked
                                    </span>
                                    <div v-else class="flex justify-end gap-2">
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            :data-test="`edit-role-${role.id}`"
                                            @click="openEdit(role)"
                                        >
                                            <Pencil />
                                            Edit
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            :aria-label="`Delete ${role.name}`"
                                            @click="askDelete(role)"
                                        >
                                            <Trash2 />
                                        </Button>
                                    </div>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </div>
            </Deferred>
        </div>

        <Dialog v-model:open="formOpen">
            <DialogContent>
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

                    <div class="grid gap-2">
                        <Label for="role_name">Name</Label>
                        <Input id="role_name" v-model="form.name" required />
                        <InputError :message="form.errors.name" />
                    </div>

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
                            :key="permission"
                            class="flex items-center gap-2"
                        >
                            <Checkbox
                                :id="`permission-${permission}`"
                                :model-value="
                                    form.permissions.includes(permission)
                                "
                                @update:model-value="toggle(permission, $event)"
                            />
                            <Label :for="`permission-${permission}`">
                                {{ actionLabel(permission) }}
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
                            {{ editing ? 'Save changes' : 'Add role' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="deleteOpen">
            <DialogContent v-if="deleting">
                <DialogHeader>
                    <DialogTitle
                        >Delete the {{ deleting.name }} role?</DialogTitle
                    >
                    <DialogDescription>
                        Only a role with no people in it can be deleted.
                    </DialogDescription>
                </DialogHeader>
                <InputError :message="deleteError" />
                <DialogFooter>
                    <Button
                        type="button"
                        variant="ghost"
                        @click="deleteOpen = false"
                    >
                        Cancel
                    </Button>
                    <Button
                        variant="destructive"
                        :loading="deleteProcessing"
                        @click="confirmDelete"
                    >
                        Delete
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
