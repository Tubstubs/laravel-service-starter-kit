<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Download } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useFileDownload } from '@/composables/useFileDownload';
import { fieldTrigger } from '@/lib/field';
import type { ExportUrl } from '@/types/table';

// Exports every row the list matches now, not only this page (CORE-30). The server reads the same
// search, filters and sort from the address as the list does.
const props = defineProps<{ url: ExportUrl }>();

const page = usePage();
const { busy, download } = useFileDownload();

const formats = [
    { value: 'excel', label: 'Excel' },
    { value: 'pdf', label: 'PDF' },
] as const;

function save(format: 'excel' | 'pdf'): void {
    const query = new URLSearchParams(page.url.split('?')[1] ?? '');
    query.delete('page');
    query.delete('per_page');

    void download(`${props.url(format)}?${query}`);
}
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <Button
                variant="outline"
                class="min-h-11 max-sm:size-11 max-sm:px-0"
                :class="fieldTrigger"
                :loading="busy"
                aria-label="Export"
                data-test="table-export"
            >
                <Download v-if="!busy" />
                <span class="max-sm:sr-only">Export</span>
            </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end">
            <DropdownMenuItem
                v-for="format in formats"
                :key="format.value"
                class="min-h-11"
                @select="save(format.value)"
            >
                {{ format.label }}
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
