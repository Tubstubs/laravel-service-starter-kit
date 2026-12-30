<script setup lang="ts">
import { Pencil } from 'lucide-vue-next';
import DetailList from '@/components/shared/DetailList.vue';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import type { DetailItem } from '@/types/ui';

// A read-only side panel for one entry of a list that has no page of its own. Clicking a row opens it. People who may change the entry get an Edit button
// that closes the panel and opens the list's existing edit dialog; nobody can change anything here.
defineProps<{
    title: string;
    description?: string;
    items: DetailItem[];
    /** Whether this person may edit this entry. */
    canEdit: boolean;
    /** The edit button's text, like "Edit Category". */
    editLabel: string;
}>();

const emit = defineEmits<{ edit: [] }>();

const open = defineModel<boolean>('open', { required: true });

function edit(): void {
    open.value = false;
    emit('edit');
}
</script>

<template>
    <Sheet v-model:open="open">
        <SheetContent class="w-full gap-0 sm:max-w-md">
            <SheetHeader>
                <SheetTitle>{{ title }}</SheetTitle>
                <!-- Read aloud only: the title and the details already say it. -->
                <SheetDescription class="sr-only">
                    {{ description ?? title }}
                </SheetDescription>
            </SheetHeader>

            <div class="flex-1 overflow-y-auto px-4 pb-4">
                <DetailList :items="items" />
            </div>

            <SheetFooter v-if="canEdit">
                <Button class="min-h-11" @click="edit">
                    <Pencil />
                    {{ editLabel }}
                </Button>
            </SheetFooter>
        </SheetContent>
    </Sheet>
</template>
