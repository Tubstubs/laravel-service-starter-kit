<script setup lang="ts">
import { Check, ChevronsUpDown, X } from 'lucide-vue-next';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Combobox,
    ComboboxAnchor,
    ComboboxEmpty,
    ComboboxGroup,
    ComboboxInput,
    ComboboxItem,
    ComboboxItemIndicator,
    ComboboxList,
    ComboboxTrigger,
} from '@/components/ui/combobox';
import type { Option } from '@/lib/displayOptions';
import { fieldTrigger } from '@/lib/field';

defineOptions({ inheritAttrs: false });

// A dropdown you can type into to find an option. One value, or several with
// `multiple`. Pass FormField's `field` with v-bind so the label and error reach it.
// With `clearLabel`, a single pick gets a button (named by it) that empties it again.
type Props = {
    options: Option<string>[];
    multiple?: boolean;
    clearLabel?: string;
    placeholder?: string;
    searchPlaceholder?: string;
    emptyText?: string;
    disabled?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    multiple: false,
    clearLabel: undefined,
    placeholder: 'Choose one',
    searchPlaceholder: 'Search',
    emptyText: 'Nothing matches.',
    disabled: false,
});

const model = defineModel<string | string[] | null>({ default: null });

const labels = computed(
    () => new Map(props.options.map((option) => [option.value, option.label])),
);

// What the closed dropdown says: the picked labels, or how many when there are many.
const summary = computed(() => {
    const picked = (
        Array.isArray(model.value) ? model.value : [model.value]
    ).filter((value): value is string => value !== null && value !== '');

    if (picked.length === 0) {
        return null;
    }

    if (picked.length > 2) {
        return `${picked.length} selected`;
    }

    return picked.map((value) => labels.value.get(value) ?? value).join(', ');
});
</script>

<template>
    <div class="flex gap-2">
        <Combobox
            v-model="model"
            class="min-w-0 flex-1"
            :multiple="multiple"
            :disabled="disabled"
        >
            <ComboboxAnchor as-child>
                <ComboboxTrigger as-child>
                    <Button
                        v-bind="$attrs"
                        variant="outline"
                        :class="fieldTrigger"
                        role="combobox"
                        class="w-full justify-between font-normal"
                        :disabled="disabled"
                    >
                        <span
                            class="truncate"
                            :class="summary ? '' : 'text-muted-foreground'"
                        >
                            {{ summary ?? placeholder }}
                        </span>
                        <ChevronsUpDown class="opacity-50" />
                    </Button>
                </ComboboxTrigger>
            </ComboboxAnchor>

            <ComboboxList class="w-(--reka-popper-anchor-width) min-w-56">
                <!-- The search starts empty; by default it would hold the picked value's id. -->
                <ComboboxInput
                    :placeholder="searchPlaceholder"
                    :display-value="() => ''"
                />
                <ComboboxEmpty class="py-6 text-center text-sm">
                    {{ emptyText }}
                </ComboboxEmpty>
                <ComboboxGroup class="max-h-72 overflow-y-auto p-1">
                    <ComboboxItem
                        v-for="option in options"
                        :key="option.value"
                        :value="option.value"
                        :text-value="option.label"
                        class="min-h-11"
                    >
                        {{ option.label }}
                        <ComboboxItemIndicator class="ml-auto">
                            <Check />
                        </ComboboxItemIndicator>
                    </ComboboxItem>
                </ComboboxGroup>
            </ComboboxList>
        </Combobox>
        <Button
            v-if="clearLabel && !multiple && model"
            type="button"
            variant="ghost"
            size="icon"
            class="size-11"
            :aria-label="clearLabel"
            :disabled="disabled"
            @click="model = null"
        >
            <X />
        </Button>
    </div>
</template>
