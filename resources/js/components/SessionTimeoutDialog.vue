<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed, useTemplateRef } from 'vue';
import {
    AlertDialog,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { useSessionTimeout } from '@/composables/useSessionTimeout';

// Mounted once in the app layout: the warning before an idle sign-out.
const page = usePage();

const { isWarning, secondsLeft, isRenewing, staySignedIn, signOut } =
    useSessionTimeout(() => page.props.sessionTimeout);

const countdown = computed(() => {
    const minutes = Math.floor(secondsLeft.value / 60);
    const seconds = String(secondsLeft.value % 60).padStart(2, '0');

    return `${minutes}:${seconds}`;
});

// Screen readers hear the time every 30 seconds, not every tick.
const spokenTimeLeft = computed(() => {
    const rounded = Math.ceil(secondsLeft.value / 30) * 30;

    return rounded >= 60
        ? `About ${rounded / 60} ${rounded === 60 ? 'minute' : 'minutes'} left.`
        : `About ${rounded} seconds left.`;
});

// "Stay Signed In" takes the focus, so Enter keeps the session.
const stayButton = useTemplateRef<{ $el: HTMLElement }>('stayButton');

function focusStayButton(event: Event): void {
    event.preventDefault();
    stayButton.value?.$el.focus();
}

// Escape counts as "stay": the dialog never closes without keeping the session or ending it.
function onOpenChange(open: boolean): void {
    if (!open) {
        void staySignedIn();
    }
}
</script>

<template>
    <AlertDialog :open="isWarning" @update:open="onOpenChange">
        <AlertDialogContent @open-auto-focus="focusStayButton">
            <AlertDialogHeader>
                <AlertDialogTitle>Are you still there?</AlertDialogTitle>
                <AlertDialogDescription>
                    You'll be signed out in
                    <span class="font-semibold text-foreground tabular-nums">
                        {{ countdown }}
                    </span>
                    because there's been no activity. Anything you haven't saved
                    will be lost.
                </AlertDialogDescription>
            </AlertDialogHeader>
            <p class="sr-only" aria-live="polite">{{ spokenTimeLeft }}</p>
            <AlertDialogFooter>
                <Button variant="outline" class="min-h-11" @click="signOut">
                    Sign Out
                </Button>
                <Button
                    ref="stayButton"
                    class="min-h-11"
                    :loading="isRenewing"
                    data-test="stay-signed-in"
                    @click="staySignedIn"
                >
                    Stay Signed In
                </Button>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
