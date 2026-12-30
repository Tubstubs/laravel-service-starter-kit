<script setup lang="ts">
import { Button } from '@/components/ui/button';

// The main cell of a row whose entry opens in a side panel (EntryDetailsSheet): a real button for
// keyboard and screen reader users. Clicking the rest of the row does the same for the mouse.
defineEmits<{ open: [] }>();
</script>

<template>
    <Button
        type="button"
        variant="link"
        class="h-auto min-h-6 p-0 font-medium text-foreground"
        @click="$emit('open')"
    >
        <slot />
    </Button>
</template>
