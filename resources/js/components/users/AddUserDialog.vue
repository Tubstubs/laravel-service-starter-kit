<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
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

// The Super Admin adds an account.
defineProps<{ roleOptions: Option<string>[] }>();

const open = defineModel<boolean>('open', { required: true });

const form = useForm({
    name: '',
    username: '',
    email: '',
    // Empty on purpose: a role is picked, never given by default.
    role: '',
    password: '',
});

watch(open, (isOpen) => {
    if (isOpen) {
        form.reset();
        form.clearErrors();
    }
});

function save(): void {
    form.submit(UserController.store(), {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[calc(100svh-2rem)] overflow-y-auto">
            <form class="space-y-4" @submit.prevent="save">
                <DialogHeader>
                    <DialogTitle>Add user</DialogTitle>
                    <DialogDescription class="sr-only">
                        They log in with the username and password you set here.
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
                    password-placeholder="Starting password"
                    password-required
                />

                <DialogFooter>
                    <Button type="button" variant="ghost" @click="open = false">
                        Cancel
                    </Button>
                    <Button type="submit" :loading="form.processing">
                        Add User
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
