<script setup lang="ts">
import { RefreshCw } from 'lucide-vue-next';
import FormField from '@/components/shared/FormField.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import type { Option } from '@/lib/displayOptions';
import { generatePassword } from '@/lib/generatePassword';

// The account fields the Add User and Edit User dialogs share: name, username, email, role and
// password. Each dialog decides what saving means; this only draws the fields and their errors.
withDefaults(
    defineProps<{
        roleOptions: Option<string>[];
        errors: Partial<
            Record<'name' | 'username' | 'email' | 'role' | 'password', string>
        >;
        roleDisabled?: boolean;
        roleHint?: string;
        passwordLabel?: string;
        passwordHint?: string;
        passwordPlaceholder?: string;
        passwordRequired?: boolean;
    }>(),
    {
        roleDisabled: false,
        roleHint: 'Decides which pages and actions they get.',
        passwordLabel: 'Password',
        passwordHint: 'Give it to them in person, not by chat.',
        passwordPlaceholder: 'Password',
        passwordRequired: false,
    },
);

const name = defineModel<string>('name', { required: true });
const username = defineModel<string>('username', { required: true });
const email = defineModel<string>('email', { required: true });
const role = defineModel<string>('role', { required: true });
const password = defineModel<string>('password', { required: true });
</script>

<template>
    <div class="space-y-4">
        <FormField label="Name" :error="errors.name" v-slot="{ field }">
            <Input v-bind="field" v-model="name" autocomplete="off" required />
        </FormField>

        <FormField
            label="Username"
            hint="Letters, numbers, dots, dashes, underscores."
            :error="errors.username"
            v-slot="{ field }"
        >
            <Input
                v-bind="field"
                v-model="username"
                autocomplete="off"
                autocapitalize="none"
                spellcheck="false"
                required
            />
        </FormField>

        <FormField
            label="Email (Optional)"
            :error="errors.email"
            v-slot="{ field }"
        >
            <Input
                v-bind="field"
                v-model="email"
                type="email"
                autocomplete="off"
            />
        </FormField>

        <FormField
            label="Role"
            :hint="roleHint"
            :error="errors.role"
            class="*:data-[slot=native-select-wrapper]:w-full"
            v-slot="{ field }"
        >
            <NativeSelect
                v-bind="field"
                v-model="role"
                class="w-full"
                required
                :disabled="roleDisabled"
            >
                <NativeSelectOption v-if="role === ''" value="" disabled>
                    Choose a role
                </NativeSelectOption>
                <NativeSelectOption
                    v-for="option in roleOptions"
                    :key="option.value"
                    :value="option.value"
                >
                    {{ option.label }}
                </NativeSelectOption>
            </NativeSelect>
        </FormField>

        <FormField
            :label="passwordLabel"
            :hint="passwordHint"
            :error="errors.password"
            v-slot="{ field }"
        >
            <div class="flex gap-2">
                <Input
                    v-bind="field"
                    v-model="password"
                    type="text"
                    autocomplete="off"
                    spellcheck="false"
                    :placeholder="passwordPlaceholder"
                    :required="passwordRequired"
                />
                <Button
                    type="button"
                    variant="outline"
                    @click="password = generatePassword()"
                >
                    <RefreshCw />
                    Generate
                </Button>
            </div>
        </FormField>
    </div>
</template>
