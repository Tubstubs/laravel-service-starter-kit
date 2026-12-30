<script setup lang="ts">
import { FileUp, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import FormField from '@/components/shared/FormField.vue';
import { Button } from '@/components/ui/button';
import { Progress } from '@/components/ui/progress';

/**
 * Drop files here or pick them with the button. It checks the type and size before
 * upload so people get a quick answer.
 *
 * That check is only a convenience: the server must check the type (by content, not
 * only the name) and the size again, and store the file on the private disk, as OWASP's
 * file upload guidance and workflow.md say. Never trust what the browser sends.
 */
type Props = {
    label: string;
    /** File types, as for <input accept>: ".pdf,.docx" or "image/*". */
    accept: string;
    /** The largest file allowed, in megabytes. */
    maxSizeMb: number;
    multiple?: boolean;
    hint?: string;
    /** The server's error for this field. */
    error?: string;
    /** Upload progress 0–100 while sending (Inertia form.progress?.percentage). */
    progress?: number | null;
    id?: string;
};

const props = withDefaults(defineProps<Props>(), {
    multiple: false,
    hint: undefined,
    error: undefined,
    progress: null,
    id: undefined,
});

const files = defineModel<File[]>({ default: () => [] });

const input = ref<HTMLInputElement | null>(null);
const dragging = ref(false);
const localError = ref<string | null>(null);

const accepted = computed(() =>
    props.accept
        .split(',')
        .map((type) => type.trim().toLowerCase())
        .filter((type) => type !== ''),
);

const sizeText = computed(() => `${props.maxSizeMb} MB`);

const hintText = computed(
    () =>
        props.hint ??
        `${accepted.value.join(', ')}, up to ${sizeText.value}${props.multiple ? ' each' : ''}.`,
);

function matchesType(file: File): boolean {
    const name = file.name.toLowerCase();
    const mime = file.type.toLowerCase();

    return accepted.value.some((type) => {
        if (type.startsWith('.')) {
            return name.endsWith(type);
        }

        if (type.endsWith('/*')) {
            return mime.startsWith(type.slice(0, -1));
        }

        return mime === type;
    });
}

function take(list: FileList | null): void {
    const picked = Array.from(list ?? []);

    if (picked.length === 0) {
        return;
    }

    const wrongType = picked.find((file) => !matchesType(file));
    const tooBig = picked.find(
        (file) => file.size > props.maxSizeMb * 1024 * 1024,
    );

    if (wrongType) {
        localError.value = `${wrongType.name} isn't a file type this takes. Use ${accepted.value.join(', ')}.`;
    } else if (tooBig) {
        localError.value = `${tooBig.name} is over ${sizeText.value}. Pick a smaller file.`;
    } else {
        localError.value = null;
        files.value = props.multiple
            ? [...files.value, ...picked]
            : [picked[0]];
    }

    if (input.value) {
        input.value.value = '';
    }
}

function drop(event: DragEvent): void {
    dragging.value = false;
    take(event.dataTransfer?.files ?? null);
}

function remove(index: number): void {
    files.value = files.value.filter((_, position) => position !== index);
}

function size(bytes: number): string {
    return bytes < 1024 * 1024
        ? `${Math.max(1, Math.round(bytes / 1024))} KB`
        : `${(bytes / 1024 / 1024).toFixed(1)} MB`;
}
</script>

<template>
    <FormField
        :id="id"
        :label="label"
        :hint="hintText"
        :error="localError ?? error"
        v-slot="{ field }"
    >
        <div
            class="flex flex-col items-center gap-3 rounded-lg border border-dashed bg-card px-6 py-8 text-center transition-colors"
            :class="dragging ? 'border-primary bg-primary/5' : ''"
            @dragover.prevent="dragging = true"
            @dragleave.prevent="dragging = false"
            @drop.prevent="drop"
        >
            <FileUp class="size-6 text-muted-foreground" aria-hidden="true" />
            <p class="text-sm text-muted-foreground">
                Drop {{ multiple ? 'files' : 'a file' }} here, or
            </p>
            <Button
                type="button"
                variant="outline"
                class="min-h-11"
                v-bind="field"
                @click="input?.click()"
            >
                Choose {{ multiple ? 'files' : 'a file' }}
            </Button>
            <input
                ref="input"
                type="file"
                class="sr-only"
                tabindex="-1"
                aria-hidden="true"
                :accept="accept"
                :multiple="multiple"
                @change="take(($event.target as HTMLInputElement).files)"
            />
        </div>

        <ul v-if="files.length > 0" class="flex flex-col gap-1">
            <li
                v-for="(file, index) in files"
                :key="`${file.name}-${index}`"
                class="flex items-center gap-2 text-sm"
            >
                <span class="min-w-0 flex-1 truncate">{{ file.name }}</span>
                <span class="text-muted-foreground">{{ size(file.size) }}</span>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    class="size-11"
                    :aria-label="`Remove ${file.name}`"
                    @click="remove(index)"
                >
                    <X />
                </Button>
            </li>
        </ul>

        <div
            v-if="progress !== null"
            class="flex items-center gap-3"
            role="status"
        >
            <Progress :model-value="progress" class="flex-1" />
            <span class="text-sm text-muted-foreground tabular-nums"
                >{{ Math.round(progress) }}%</span
            >
        </div>
    </FormField>
</template>
