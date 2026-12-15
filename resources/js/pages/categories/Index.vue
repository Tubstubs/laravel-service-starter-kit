<script setup lang="ts">
import { Deferred, Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';
import CategoryController from '@/actions/App/Http/Controllers/CategoryController';
import InputError from '@/components/InputError.vue';
import TableSkeleton from '@/components/skeletons/TableSkeleton.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import AppLayout from '@/layouts/AppLayout.vue';
import { index } from '@/routes/categories';
import type { BreadcrumbItem } from '@/types';

/*
 * Example module page. It shows the patterns to copy: a deferred list with a
 * skeleton, a search box, one dialog for add and edit, and a confirm before delete.
 */

type CategoryRow = {
    id: number;
    name: string;
    description: string | null;
    is_active: boolean;
};

const props = defineProps<{
    // Sent after the page opens, so the table shows a skeleton first.
    categories?: CategoryRow[];
    filters: { search: string };
    canManage: boolean;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Categories', href: index() }];

const search = ref(props.filters.search);

function runSearch(): void {
    router.get(
        index({ query: { search: search.value || undefined } }),
        {},
        { preserveState: true, replace: true, only: ['categories', 'filters'] },
    );
}

// Add and edit share one dialog: `editing` is null when adding.
const editing = ref<CategoryRow | null>(null);
const formOpen = ref(false);
const form = useForm({ name: '', description: '', is_active: true });

function openAdd(): void {
    editing.value = null;
    form.reset();
    form.clearErrors();
    formOpen.value = true;
}

function openEdit(category: CategoryRow): void {
    editing.value = category;
    form.clearErrors();
    form.name = category.name;
    form.description = category.description ?? '';
    form.is_active = category.is_active;
    formOpen.value = true;
}

function save(): void {
    const target = editing.value
        ? CategoryController.update(editing.value.id)
        : CategoryController.store();

    form.submit(target, {
        preserveScroll: true,
        onSuccess: () => {
            formOpen.value = false;
        },
    });
}

const deleting = ref<CategoryRow | null>(null);
const deleteOpen = ref(false);
const deleteProcessing = ref(false);

function askDelete(category: CategoryRow): void {
    deleting.value = category;
    deleteOpen.value = true;
}

function confirmDelete(): void {
    if (!deleting.value) {
        return;
    }

    router.visit(CategoryController.destroy(deleting.value.id), {
        preserveScroll: true,
        onStart: () => (deleteProcessing.value = true),
        onFinish: () => (deleteProcessing.value = false),
        onSuccess: () => (deleteOpen.value = false),
    });
}
</script>

<template>
    <Head title="Categories" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-6 p-8">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="flex flex-col gap-2">
                    <h1 class="text-3xl font-bold tracking-tight">
                        Categories
                    </h1>
                    <p class="text-muted-foreground">
                        An example module. Copy its pattern for your own pages,
                        or delete it.
                    </p>
                </div>

                <Button
                    v-if="canManage"
                    data-test="add-category"
                    @click="openAdd"
                >
                    <Plus />
                    Add category
                </Button>
            </div>

            <form
                class="flex max-w-sm gap-2"
                role="search"
                @submit.prevent="runSearch"
            >
                <Label for="search" class="sr-only">Search categories</Label>
                <Input
                    id="search"
                    v-model="search"
                    type="search"
                    placeholder="Search by name"
                />
                <Button type="submit" variant="outline">
                    <Search />
                    Search
                </Button>
            </form>

            <Deferred data="categories">
                <template #fallback>
                    <TableSkeleton :rows="5" label="Loading categories" />
                </template>

                <div class="rounded-lg border bg-card">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Name</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead v-if="canManage" class="sr-only">
                                    Actions
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-if="categories?.length === 0">
                                <TableCell
                                    :colspan="canManage ? 3 : 2"
                                    class="py-8 text-center text-muted-foreground"
                                >
                                    No categories found.
                                </TableCell>
                            </TableRow>
                            <TableRow
                                v-for="category in categories"
                                :key="category.id"
                            >
                                <TableCell>
                                    <div class="font-medium">
                                        {{ category.name }}
                                    </div>
                                    <div
                                        v-if="category.description"
                                        class="text-sm text-muted-foreground"
                                    >
                                        {{ category.description }}
                                    </div>
                                </TableCell>
                                <TableCell>
                                    <Badge
                                        :variant="
                                            category.is_active
                                                ? 'secondary'
                                                : 'outline'
                                        "
                                    >
                                        {{
                                            category.is_active
                                                ? 'Active'
                                                : 'Inactive'
                                        }}
                                    </Badge>
                                </TableCell>
                                <TableCell v-if="canManage" class="text-right">
                                    <div class="flex justify-end gap-2">
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            @click="openEdit(category)"
                                        >
                                            <Pencil />
                                            Edit
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            :aria-label="`Delete ${category.name}`"
                                            @click="askDelete(category)"
                                        >
                                            <Trash2 />
                                        </Button>
                                    </div>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </div>
            </Deferred>
        </div>

        <Dialog v-model:open="formOpen">
            <DialogContent>
                <form class="space-y-6" @submit.prevent="save">
                    <DialogHeader>
                        <DialogTitle>
                            {{
                                editing
                                    ? `Edit ${editing.name}`
                                    : 'Add category'
                            }}
                        </DialogTitle>
                        <DialogDescription>
                            Names must be unique. Inactive categories stay in
                            the list but can't be picked.
                        </DialogDescription>
                    </DialogHeader>

                    <div class="grid gap-2">
                        <Label for="category_name">Name</Label>
                        <Input
                            id="category_name"
                            v-model="form.name"
                            required
                        />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="category_description">
                            Description (optional)
                        </Label>
                        <Input
                            id="category_description"
                            v-model="form.description"
                        />
                        <InputError :message="form.errors.description" />
                    </div>

                    <div class="flex items-center gap-2">
                        <Checkbox
                            id="category_active"
                            v-model="form.is_active"
                        />
                        <Label for="category_active">Active</Label>
                        <InputError :message="form.errors.is_active" />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="ghost"
                            @click="formOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button
                            :disabled="!form.name"
                            :loading="form.processing"
                        >
                            {{ editing ? 'Save changes' : 'Add category' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="deleteOpen">
            <DialogContent v-if="deleting">
                <DialogHeader>
                    <DialogTitle>Delete {{ deleting.name }}?</DialogTitle>
                    <DialogDescription>
                        This can't be undone. Mark it inactive instead if you
                        may need it again.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="ghost"
                        @click="deleteOpen = false"
                    >
                        Cancel
                    </Button>
                    <Button
                        variant="destructive"
                        :loading="deleteProcessing"
                        @click="confirmDelete"
                    >
                        Delete
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
