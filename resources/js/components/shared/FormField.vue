<script setup lang="ts">
import { computed, useId } from 'vue';
import {
    Field,
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/ui/field';

// A label, the control, and under it an optional hint and the error,
// tied together for screen readers. The control goes in the slot and binds `field`:
//
//     <FormField label="Title" :error="form.errors.title" v-slot="{ field }">
//         <Input v-bind="field" v-model="form.title" />
//     </FormField>
type Props = {
    label: string;
    id?: string;
    hint?: string;
    error?: string;
};

const props = defineProps<Props>();

const slots = defineSlots<{
    default(props: {
        field: {
            id: string;
            'aria-describedby': string | undefined;
            'aria-invalid': true | undefined;
        };
    }): unknown;
    hint?(): unknown;
}>();

const generatedId = useId();
const controlId = computed(() => props.id ?? generatedId);
const hintId = computed(() => `${controlId.value}-hint`);
const errorId = computed(() => `${controlId.value}-error`);

const field = computed(() => {
    const describedBy = [
        props.hint || slots.hint ? hintId.value : null,
        props.error ? errorId.value : null,
    ].filter((id): id is string => id !== null);

    return {
        id: controlId.value,
        'aria-describedby':
            describedBy.length > 0 ? describedBy.join(' ') : undefined,
        'aria-invalid': props.error ? (true as const) : undefined,
    };
});
</script>

<template>
    <Field class="gap-2" :data-invalid="error ? true : undefined">
        <FieldLabel :for="controlId">{{ label }}</FieldLabel>
        <slot :field="field" />
        <!-- A hint or an error sits under the control and takes room only when there is one, so a
             form stays tight; an error appearing makes the form one line longer. -->
        <div v-if="hint || $slots.hint || error" class="flex flex-col gap-1">
            <FieldDescription v-if="hint || $slots.hint" :id="hintId">
                <slot name="hint">{{ hint }}</slot>
            </FieldDescription>
            <FieldError v-if="error" :id="errorId">{{ error }}</FieldError>
        </div>
    </Field>
</template>
