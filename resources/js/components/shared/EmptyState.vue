<script setup lang="ts">
import { CircleAlert, Inbox, SearchX } from 'lucide-vue-next';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Empty,
    EmptyContent,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';

// Three kinds: "nothing here yet" (with an optional action to add the first one),
// "nothing matches these filters" (with a Reset Filters action) and "could not load"
// (with a Try Again action).
type Props = {
    variant?: 'empty' | 'no-results' | 'error';
    title?: string;
    description?: string;
};

const props = withDefaults(defineProps<Props>(), {
    variant: 'empty',
    title: undefined,
    description: undefined,
});

const emit = defineEmits<{ reset: []; retry: [] }>();

const heading = computed(
    () =>
        props.title ??
        (props.variant === 'no-results'
            ? 'No matches'
            : props.variant === 'error'
              ? 'Could not load this list'
              : 'Nothing here yet'),
);

const text = computed(
    () =>
        props.description ??
        (props.variant === 'no-results'
            ? 'Nothing matches these filters. Change them, or reset to see everything.'
            : undefined),
);
</script>

<template>
    <Empty class="border border-solid bg-card">
        <EmptyHeader>
            <EmptyMedia variant="icon">
                <slot name="icon">
                    <CircleAlert v-if="variant === 'error'" />
                    <SearchX v-else-if="variant === 'no-results'" />
                    <Inbox v-else />
                </slot>
            </EmptyMedia>
            <EmptyTitle>{{ heading }}</EmptyTitle>
            <EmptyDescription v-if="text || $slots.description">
                <slot name="description">{{ text }}</slot>
            </EmptyDescription>
        </EmptyHeader>
        <EmptyContent v-if="variant !== 'empty' || $slots.action">
            <slot name="action">
                <Button
                    v-if="variant === 'error'"
                    variant="outline"
                    class="min-h-11"
                    data-test="retry-load"
                    @click="emit('retry')"
                >
                    Try Again
                </Button>
                <Button
                    v-else
                    variant="outline"
                    class="min-h-11"
                    data-test="reset-filters"
                    @click="emit('reset')"
                >
                    Reset Filters
                </Button>
            </slot>
        </EmptyContent>
    </Empty>
</template>
