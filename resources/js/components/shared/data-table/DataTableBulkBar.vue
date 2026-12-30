<script setup lang="ts">
import { Button } from '@/components/ui/button';

// Shown while rows are picked: how many, the actions for them, and Clear.
// Actions get the exact row ids; a destructive one asks first through useConfirm().
defineProps<{ count: number }>();

const emit = defineEmits<{ clear: [] }>();
</script>

<template>
    <div
        class="flex flex-wrap items-center gap-3 rounded-lg border bg-card px-4 py-2"
        role="region"
        aria-label="Actions for the picked rows"
    >
        <p class="text-sm font-medium">{{ count }} selected</p>
        <div class="flex flex-wrap items-center gap-2">
            <slot />
        </div>
        <Button variant="ghost" class="ml-auto min-h-11" @click="emit('clear')">
            Clear
        </Button>
    </div>
</template>
