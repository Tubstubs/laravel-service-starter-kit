<script setup lang="ts" generic="T extends string">
import { useId } from 'vue';
import type { Option } from '@/lib/displayOptions';

// Pick one of a few choices. Real radio buttons, so arrow keys and screen readers just work.
defineProps<{
    label: string;
    /** One short line, only when the choices need explaining. */
    description?: string;
    options: Option<T>[];
    modelValue: T;
}>();

const emit = defineEmits<{ 'update:modelValue': [value: T] }>();

const id = useId();
</script>

<template>
    <fieldset :aria-describedby="description ? `${id}-description` : undefined">
        <legend class="text-sm font-medium">{{ label }}</legend>
        <p
            v-if="description"
            :id="`${id}-description`"
            class="mt-0.5 text-sm text-muted-foreground"
        >
            {{ description }}
        </p>
        <div
            class="mt-3 grid max-w-md auto-cols-fr grid-flow-col gap-1 rounded-lg bg-muted p-1"
        >
            <label
                v-for="option in options"
                :key="option.value"
                class="flex min-h-9 cursor-pointer items-center justify-center rounded-md border border-transparent px-3 text-sm text-muted-foreground transition-colors hover:text-foreground has-checked:border-input has-checked:bg-card has-checked:font-medium has-checked:text-foreground has-focus-visible:ring-2 has-focus-visible:ring-ring"
            >
                <input
                    type="radio"
                    class="sr-only"
                    :name="id"
                    :value="option.value"
                    :checked="option.value === modelValue"
                    @change="emit('update:modelValue', option.value)"
                />
                {{ option.label }}
            </label>
        </div>
    </fieldset>
</template>
