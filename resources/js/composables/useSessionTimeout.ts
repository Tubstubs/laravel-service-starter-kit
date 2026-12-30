import { router } from '@inertiajs/vue3';
import {
    useEventListener,
    useLocalStorage,
    useNow,
    useThrottleFn,
} from '@vueuse/core';
import { computed, onScopeDispose, ref, toValue, watch } from 'vue';
import type { ComputedRef, MaybeRefOrGetter, Ref } from 'vue';
import SessionController from '@/actions/App/Http/Controllers/SessionController';
import { login, logout } from '@/routes';
import type { SessionTimeout } from '@/types';

/** While someone is active, reach the server at most this often to keep the session open. */
const KEEP_ALIVE_AFTER_MS = 60_000;

/** Sign out a little before the server's own deadline, while the request can still go through. */
const SIGN_OUT_EARLY_MS = 10_000;

const SIGNED_OUT_KEY = 'app.session.signed-out-at';

const ACTIVITY_EVENTS = [
    'pointerdown',
    'pointermove',
    'keydown',
    'wheel',
    'touchstart',
    'scroll',
] as const;

/**
 * The idle countdown. The server ends a session a set number of minutes after its last
 * request, so this counts from the last time any open tab reached the server. Activity on the page
 * reaches the server now and then, so someone filling in a long form isn't signed out. Near the end
 * `isWarning` turns true; from then on only `staySignedIn()` keeps the session open.
 */
export function useSessionTimeout(
    timeout: MaybeRefOrGetter<SessionTimeout | null>,
): {
    isWarning: ComputedRef<boolean>;
    secondsLeft: ComputedRef<number>;
    isRenewing: Ref<boolean>;
    staySignedIn: () => Promise<void>;
    signOut: () => void;
} {
    // Shared by every tab, so a tab left in the background follows the one being used.
    const lastServerContact = useLocalStorage<number>(
        'app.session.last-server-contact',
        Date.now(),
    );
    const signedOutAt = useLocalStorage<number>(SIGNED_OUT_KEY, 0);
    lastServerContact.value = Date.now();

    const now = useNow({ interval: 1000 });
    const isRenewing = ref(false);
    let isSigningOut = false;

    const settings = computed(() => toValue(timeout));
    const timeoutMs = computed(() =>
        settings.value ? settings.value.minutes * 60_000 : null,
    );

    const serverDeadline = computed(() =>
        timeoutMs.value === null
            ? Infinity
            : lastServerContact.value + timeoutMs.value,
    );

    const msLeft = computed(() =>
        Math.max(
            0,
            serverDeadline.value - SIGN_OUT_EARLY_MS - now.value.getTime(),
        ),
    );

    const secondsLeft = computed(() => Math.ceil(msLeft.value / 1000));

    const isWarning = computed(
        () =>
            settings.value !== null &&
            msLeft.value <= settings.value.warning_seconds * 1000,
    );

    const touched = (): void => {
        lastServerContact.value = Date.now();
    };
    const stopOnSuccess = router.on('success', touched);
    const stopOnError = router.on('error', touched);
    onScopeDispose(() => {
        stopOnSuccess();
        stopOnError();
    });

    async function staySignedIn(): Promise<void> {
        isRenewing.value = true;

        try {
            const response = await fetch(SessionController.keepAlive.url(), {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            if (response.ok) {
                touched();
            } else if (response.status === 401) {
                window.location.assign(login.url());
            }
        } finally {
            isRenewing.value = false;
        }
    }

    const onActivity = useThrottleFn(() => {
        if (
            !isWarning.value &&
            Date.now() - lastServerContact.value > KEEP_ALIVE_AFTER_MS
        ) {
            void staySignedIn();
        }
    }, 5000);

    useEventListener(window, [...ACTIVITY_EVENTS], onActivity, {
        passive: true,
    });

    /** Leave once: post the sign-out, or with nothing to post, just go to the login page. */
    function leave(signOutUrl: string | null): void {
        if (isSigningOut) {
            return;
        }

        isSigningOut = true;

        if (signOutUrl === null) {
            window.location.assign(login.url());

            return;
        }

        router.flushAll();

        // Another tab may have ended the session a moment earlier, so this request is refused.
        const stopOnInvalid = router.on('invalid', (event) => {
            event.preventDefault();
            window.location.assign(login.url());
        });

        router.post(
            signOutUrl,
            {},
            {
                onFinish: () => {
                    stopOnInvalid();
                    // Only now, or another tab would reach the login page while still signed in.
                    // Written directly, because this page may already be gone.
                    localStorage.setItem(SIGNED_OUT_KEY, String(Date.now()));
                },
            },
        );
    }

    function signOut(): void {
        leave(logout.url());
    }

    watch(msLeft, (left) => {
        if (left > 0 || timeoutMs.value === null) {
            return;
        }

        // Another tab already signed out, or the computer slept past the server's deadline:
        // the session is gone, so a request would fail. Go to the login page instead.
        const isSessionGone =
            Date.now() - signedOutAt.value < 60_000 ||
            Date.now() >= serverDeadline.value;

        leave(isSessionGone ? null : SessionController.expire.url());
    });

    // A sign-out in another tab ends this one too.
    watch(signedOutAt, (at, previous) => {
        if (at > previous) {
            leave(null);
        }
    });

    return { isWarning, secondsLeft, isRenewing, staySignedIn, signOut };
}
