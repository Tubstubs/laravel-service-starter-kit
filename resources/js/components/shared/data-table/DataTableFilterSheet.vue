<script setup lang="ts">
import { ChevronDown } from 'lucide-vue-next';
import DataTableDateFilter from '@/components/shared/data-table/DataTableDateFilter.vue';
import DataTableFilterChecklist from '@/components/shared/data-table/DataTableFilterChecklist.vue';
import { facetSummary } from '@/components/shared/data-table/filterSummary';
import { Button } from '@/components/ui/button';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { Label } from '@/components/ui/label';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import type { Option } from '@/lib/displayOptions';
import { fieldTrigger } from '@/lib/field';
import type { TableFacets } from '@/types/table';

// The phone's filters: a bottom sheet with each filter as a section. Filters apply at once; the
// footer only closes the sheet, or clears the filters (never the search text).
defineProps<{
    filters: {
        name: string;
        label: string;
        type: 'faceted' | 'dateRange';
        options: Option<string>[];
    }[];
    values: Record<string, string>;
    facets?: TableFacets;
    /** How many rows match now; undefined while the list loads. */
    total?: number;
    activeCount: number;
}>();

const emit = defineEmits<{
    filter: [name: string, value: string | null];
    clear: [];
}>();

const open = defineModel<boolean>('open', { required: true });

// A list this long would push the next filter off the screen, so it folds.
const LONG_LIST = 6;
</script>

<template>
    <Sheet v-model:open="open">
        <!-- The button that opens it. -->
        <slot />
        <SheetContent
            side="bottom"
            class="max-h-[85dvh] gap-0 rounded-t-xl p-0"
        >
            <SheetHeader>
                <SheetTitle>Filters</SheetTitle>
                <SheetDescription class="sr-only">
                    Narrow the list. Changes apply at once.
                </SheetDescription>
            </SheetHeader>

            <div class="flex flex-1 flex-col gap-5 overflow-y-auto px-4 pb-4">
                <section
                    v-for="filter in filters"
                    :key="filter.name"
                    class="flex flex-col gap-1"
                >
                    <template v-if="filter.type === 'dateRange'">
                        <Label :for="`sheet-filter-${filter.name}`">
                            {{ filter.label }}
                        </Label>
                        <DataTableDateFilter
                            :id="`sheet-filter-${filter.name}`"
                            class="w-full"
                            placeholder="Any Date"
                            :name="`sheet-${filter.name}`"
                            :label="filter.label"
                            :value="values[filter.name]"
                            @change="emit('filter', filter.name, $event)"
                        />
                    </template>

                    <Collapsible
                        v-else-if="filter.options.length > LONG_LIST"
                        v-slot="{ open: unfolded }"
                    >
                        <CollapsibleTrigger as-child>
                            <Button
                                variant="outline"
                                class="min-h-11 w-full justify-between"
                                :class="fieldTrigger"
                            >
                                <span class="flex min-w-0 gap-2">
                                    {{ filter.label }}
                                    <span
                                        v-if="
                                            facetSummary(
                                                filter.options,
                                                values[filter.name],
                                            )
                                        "
                                        class="truncate font-normal text-muted-foreground"
                                    >
                                        {{
                                            facetSummary(
                                                filter.options,
                                                values[filter.name],
                                            )
                                        }}
                                    </span>
                                </span>
                                <ChevronDown
                                    class="shrink-0 opacity-50 transition-transform"
                                    :class="unfolded ? 'rotate-180' : ''"
                                />
                            </Button>
                        </CollapsibleTrigger>
                        <CollapsibleContent
                            class="mt-1 max-h-72 overflow-y-auto rounded-md border"
                        >
                            <DataTableFilterChecklist
                                :name="`sheet-${filter.name}`"
                                :label="filter.label"
                                :options="filter.options"
                                :counts="facets?.[filter.name]"
                                :value="values[filter.name]"
                                @change="emit('filter', filter.name, $event)"
                            />
                        </CollapsibleContent>
                    </Collapsible>

                    <template v-else>
                        <p class="text-sm leading-none font-medium">
                            {{ filter.label }}
                        </p>
                        <DataTableFilterChecklist
                            :name="`sheet-${filter.name}`"
                            :label="filter.label"
                            :options="filter.options"
                            :counts="facets?.[filter.name]"
                            :value="values[filter.name]"
                            @change="emit('filter', filter.name, $event)"
                        />
                    </template>
                </section>
            </div>

            <SheetFooter class="flex-row border-t">
                <Button
                    v-if="activeCount > 0"
                    variant="outline"
                    class="min-h-11"
                    @click="emit('clear')"
                >
                    Clear Filters
                </Button>
                <Button class="min-h-11 flex-1" @click="open = false">
                    {{
                        total === undefined
                            ? 'Show Results'
                            : `Show ${total.toLocaleString('en-PH')} ${total === 1 ? 'Result' : 'Results'}`
                    }}
                </Button>
            </SheetFooter>
        </SheetContent>
    </Sheet>
</template>
