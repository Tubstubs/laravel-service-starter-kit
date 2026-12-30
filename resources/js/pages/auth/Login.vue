<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import PasswordInput from '@/components/PasswordInput.vue';
import FormField from '@/components/shared/FormField.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AuthBase from '@/layouts/AuthLayout.vue';
import { store } from '@/routes/login';

defineProps<{
    status?: string;
}>();

// Both fields start empty again after a failed try; resetOnError clears the password.
const username = ref('');
</script>

<template>
    <AuthBase
        title="Log in to your account"
        description="Enter your username and password"
    >
        <Head title="Log in" />

        <div
            v-if="status"
            class="mb-4 text-center text-sm font-medium text-success"
        >
            {{ status }}
        </div>

        <Form
            v-bind="store.form()"
            :reset-on-success="['password']"
            :reset-on-error="['password']"
            @error="username = ''"
            v-slot="{ errors, processing }"
            class="flex flex-col gap-4"
        >
            <div class="flex flex-col gap-4">
                <FormField
                    id="username"
                    label="Username"
                    :error="errors.username"
                    v-slot="{ field }"
                >
                    <Input
                        v-bind="field"
                        v-model="username"
                        type="text"
                        name="username"
                        required
                        autofocus
                        :tabindex="1"
                        autocomplete="username"
                        placeholder="jdelacruz"
                    />
                </FormField>

                <FormField
                    id="password"
                    label="Password"
                    :error="errors.password"
                    v-slot="{ field }"
                >
                    <PasswordInput
                        v-bind="field"
                        name="password"
                        required
                        :tabindex="2"
                        autocomplete="current-password"
                        placeholder="Password"
                    />
                </FormField>
            </div>

            <Button
                type="submit"
                class="w-full"
                :tabindex="3"
                :loading="processing"
                data-test="login-button"
            >
                Log In
            </Button>

            <p class="text-center text-sm text-muted-foreground">
                Forgot your password? Ask your administrator.
            </p>
        </Form>
    </AuthBase>
</template>
