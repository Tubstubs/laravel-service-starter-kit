<script setup lang="ts">
import { MoreHorizontal } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

// The menu at the end of a row. Its name says whose row it is, for screen readers.
// Put DropdownMenuItem entries in the slot.
defineProps<{ name: string }>();
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <Button
                variant="ghost"
                size="icon"
                class="size-11"
                :aria-label="`Actions for ${name}`"
            >
                <MoreHorizontal />
            </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="w-52">
            <slot />
        </DropdownMenuContent>
    </DropdownMenu>
</template>
