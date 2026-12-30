<script setup lang="ts">
import { ArrowDown, ArrowUp, ChevronsUpDown } from 'lucide-vue-next';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';

// A header that sorts its column. Click sorts by it; Shift+click adds it to the sort.
const props = defineProps<{
    label: string;
    canSort: boolean;
    sorted: false | 'asc' | 'desc';
    sortIndex: number;
    showIndex: boolean;
}>();

const emit = defineEmits<{ toggle: [event: MouseEvent] }>();

const hint = computed(() => {
    if (props.sorted === 'asc') {
        return 'sorted A to Z, or oldest first';
    }

    if (props.sorted === 'desc') {
        return 'sorted Z to A, or newest first';
    }

    return 'not sorted';
});
</script>

<template>
    <span v-if="!canSort">{{ label }}</span>
    <Button
        v-else
        variant="ghost"
        class="-ml-3 min-h-11 px-3 font-medium"
        :title="`Sort by ${label.toLowerCase()}. Shift-click to sort by more than one column.`"
        @click="emit('toggle', $event)"
    >
        {{ label }}
        <ArrowUp v-if="sorted === 'asc'" aria-hidden="true" />
        <ArrowDown v-else-if="sorted === 'desc'" aria-hidden="true" />
        <ChevronsUpDown v-else class="opacity-40" aria-hidden="true" />
        <span v-if="sorted && showIndex" class="text-xs text-muted-foreground">
            {{ sortIndex + 1 }}
        </span>
        <span class="sr-only">, {{ hint }}</span>
    </Button>
</template>
