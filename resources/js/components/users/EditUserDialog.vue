<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import UserDetailsController from '@/actions/App/Http/Controllers/Admin/UserDetailsController';
import UserPasswordController from '@/actions/App/Http/Controllers/Admin/UserPasswordController';
import UserRoleController from '@/actions/App/Http/Controllers/Admin/UserRoleController';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import UserAccountFields from '@/components/users/UserAccountFields.vue';
import type { Option } from '@/lib/displayOptions';

// The Super Admin edits one account in one place: details, role and a new password. Each part
// saves through its own endpoint, and only the parts that changed are sent, one after another;
// the first one the server refuses stops the rest and shows its error.
const props = defineProps<{
    user: {
        id: number;
        name: string;
        username: string;
        email: string | null;
        roles: string[];
        // False on your own account and on the last active Super Admin.
        can_change_role: boolean;
    } | null;
    roleOptions: Option<string>[];
}>();

const open = defineModel<boolean>('open', { required: true });

const form = useForm({
    name: '',
    username: '',
    email: '',
    role: '',
    password: '',
});

const saving = ref(false);

watch(open, (isOpen) => {
    if (!isOpen || !props.user) {
        return;
    }

    form.defaults({
        name: props.user.name,
        username: props.user.username,
        email: props.user.email ?? '',
        role: props.user.roles[0] ?? '',
        password: '',
    });
    form.reset();
    form.clearErrors();
});

type Step = { url: string; data: Record<string, string> };

function changedSteps(userId: number): Step[] {
    const steps: Step[] = [];
    const user = props.user;

    if (
        user &&
        (form.name !== user.name ||
            form.username !== user.username ||
            form.email !== (user.email ?? ''))
    ) {
        steps.push({
            url: UserDetailsController.update.url(userId),
            data: {
                name: form.name,
                username: form.username,
                email: form.email,
            },
        });
    }

    if (user?.can_change_role && form.role !== (user.roles[0] ?? '')) {
        steps.push({
            url: UserRoleController.update.url(userId),
            data: { role: form.role },
        });
    }

    if (form.password !== '') {
        steps.push({
            url: UserPasswordController.update.url(userId),
            data: { password: form.password },
        });
    }

    return steps;
}

function runSteps(steps: Step[]): void {
    const [step, ...rest] = steps;

    if (!step) {
        saving.value = false;
        open.value = false;

        return;
    }

    form.transform(() => step.data).put(step.url, {
        preserveScroll: true,
        onSuccess: () => runSteps(rest),
        onError: () => {
            saving.value = false;
        },
    });
}

function save(): void {
    if (!props.user) {
        return;
    }

    const steps = changedSteps(props.user.id);

    if (steps.length === 0) {
        open.value = false;

        return;
    }

    saving.value = true;
    form.clearErrors();
    runSteps(steps);
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            v-if="user"
            class="max-h-[calc(100svh-2rem)] overflow-y-auto"
        >
            <form class="space-y-4" @submit.prevent="save">
                <DialogHeader>
                    <DialogTitle>Edit {{ user.name }}</DialogTitle>
                    <DialogDescription>
                        Change only what you need. A new username or password
                        takes effect at their next log in, so tell
                        {{ user.name }} in person.
                    </DialogDescription>
                </DialogHeader>

                <UserAccountFields
                    v-model:name="form.name"
                    v-model:username="form.username"
                    v-model:email="form.email"
                    v-model:role="form.role"
                    v-model:password="form.password"
                    :errors="form.errors"
                    :role-options="roleOptions"
                    :role-disabled="!user.can_change_role"
                    :role-hint="
                        user.can_change_role
                            ? 'Applies the next time a page loads.'
                            : 'You can\'t change your own role or the last Super Admin\'s.'
                    "
                    password-label="New Password"
                    password-hint="A new password signs them out everywhere."
                    password-placeholder="Keep current password"
                />

                <DialogFooter>
                    <Button type="button" variant="ghost" @click="open = false">
                        Cancel
                    </Button>
                    <Button type="submit" :loading="saving">
                        Save Changes
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
