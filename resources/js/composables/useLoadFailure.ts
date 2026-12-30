import { router } from '@inertiajs/vue3';
import { ref } from 'vue';

// True after a request fails (the server errors, or the connection drops) until the next one
// starts. A list that is still waiting for its data shows "could not load" instead of a skeleton.
const failed = ref(false);

router.on('start', () => {
    failed.value = false;
});
router.on('exception', () => {
    failed.value = true;
});
router.on('invalid', () => {
    failed.value = true;
});

export function useLoadFailure(): {
    failed: typeof failed;
    retry: (only: string[]) => void;
} {
    return {
        failed,
        retry: (only) => router.reload({ only }),
    };
}
