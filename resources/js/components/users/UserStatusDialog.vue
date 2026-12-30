<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { computed } from 'vue';
import UserStatusController from '@/actions/App/Http/Controllers/Admin/UserStatusController';
import FormField from '@/components/shared/FormField.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Textarea } from '@/components/ui/textarea';

// The Super Admin deactivates a user or lets them log in again. The reason goes to
// the audit trail. This dialog is the confirm step: nothing changes until its button is pressed.
const props = defineProps<{
    user: { id: number; name: string; is_active: boolean } | null;
}>();

const open = defineModel<boolean>('open', { required: true });

const deactivating = computed(() => props.user?.is_active ?? false);
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent v-if="user">
            <Form
                v-bind="UserStatusController.update.form(user.id)"
                :options="{ preserveScroll: true }"
                class="space-y-4"
                @success="open = false"
                v-slot="{ errors, processing }"
            >
                <DialogHeader>
                    <DialogTitle>
                        {{ deactivating ? 'Deactivate' : 'Reactivate' }}
                        {{ user.name }}?
                    </DialogTitle>
                    <DialogDescription v-if="deactivating">
                        {{ user.name }} is signed out now and can't log in until
                        you reactivate the account. Their records and history
                        stay.
                    </DialogDescription>
                    <DialogDescription v-else>
                        {{ user.name }} can log in again with their current
                        password.
                    </DialogDescription>
                </DialogHeader>

                <input
                    type="hidden"
                    name="is_active"
                    :value="deactivating ? '0' : '1'"
                />

                <FormField
                    label="Reason"
                    hint="Saved in the audit trail."
                    :error="errors.reason"
                    v-slot="{ field }"
                >
                    <Textarea
                        v-bind="field"
                        name="reason"
                        rows="3"
                        maxlength="500"
                        :placeholder="
                            deactivating
                                ? 'For example, left on 15 December'
                                : 'For example, back from leave'
                        "
                        required
                    />
                </FormField>

                <DialogFooter>
                    <Button type="button" variant="ghost" @click="open = false">
                        Cancel
                    </Button>
                    <Button :loading="processing">
                        {{
                            deactivating
                                ? 'Deactivate Account'
                                : 'Reactivate Account'
                        }}
                    </Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
