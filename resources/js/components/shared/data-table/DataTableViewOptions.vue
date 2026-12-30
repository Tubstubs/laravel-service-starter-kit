<script setup lang="ts">
import { Columns3 } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuCheckboxItem,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { fieldTrigger } from '@/lib/field';

// Show or hide columns. The choice is kept on this device for this table. The root is a menu, which
// draws nothing, so a class or attribute given to this component goes to the button.
defineOptions({ inheritAttrs: false });

defineProps<{
    columns: { id: string; label: string; visible: boolean }[];
}>();

const emit = defineEmits<{ toggle: [id: string, visible: boolean] }>();
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <Button
                v-bind="$attrs"
                variant="outline"
                :class="fieldTrigger"
                class="min-h-11"
            >
                <Columns3 />
                Columns
            </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="w-52">
            <DropdownMenuLabel>Show columns</DropdownMenuLabel>
            <DropdownMenuSeparator />
            <DropdownMenuCheckboxItem
                v-for="column in columns"
                :key="column.id"
                class="min-h-11"
                :model-value="column.visible"
                @select.prevent
                @update:model-value="emit('toggle', column.id, $event === true)"
            >
                {{ column.label }}
            </DropdownMenuCheckboxItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
