<script setup lang="ts">
import {
    AlertDialog,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { useConfirmDialogState } from '@/composables/useConfirm';

// Mounted once in the app layout. Pages ask through useConfirm().
const { state, settle } = useConfirmDialogState();

function onOpenChange(open: boolean): void {
    if (!open) {
        settle(false);
    }
}
</script>

<template>
    <AlertDialog :open="state.open" @update:open="onOpenChange">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>{{ state.title }}</AlertDialogTitle>
                <AlertDialogDescription v-if="state.description">
                    {{ state.description }}
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <!-- Cancel comes first, so it has the focus when the dialog opens. -->
                <AlertDialogCancel class="min-h-11">
                    {{ state.cancelLabel }}
                </AlertDialogCancel>
                <Button
                    :variant="state.destructive ? 'destructive' : 'default'"
                    class="min-h-11"
                    data-test="confirm-dialog-confirm"
                    @click="settle(true)"
                >
                    {{ state.confirmLabel }}
                </Button>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
