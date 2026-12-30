<script setup lang="ts">
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import type { StatusTone } from '@/types/ui';

// A pill only for a real state (a status). It always shows its text, so the
// color is never the only sign of what it means.
const props = withDefaults(
    defineProps<{
        label: string;
        tone?: StatusTone;
    }>(),
    { tone: 'neutral' },
);

const tones: Record<StatusTone, string> = {
    neutral: 'bg-muted text-muted-foreground',
    info: 'bg-info-soft text-foreground',
    success: 'bg-success-soft text-success',
    warning: 'bg-warning-soft text-warning',
    danger: 'bg-destructive/10 text-destructive',
};

const classes = computed(() => cn('border-transparent', tones[props.tone]));
</script>

<template>
    <Badge variant="outline" :class="classes">{{ label }}</Badge>
</template>
