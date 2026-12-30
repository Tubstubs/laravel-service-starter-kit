import { reactive, readonly } from 'vue';

export type ConfirmOptions = {
    title: string;
    description?: string;
    confirmLabel?: string;
    cancelLabel?: string;
    /** Red confirm button, for deleting or another change that can't be undone. */
    destructive?: boolean;
};

type ConfirmState = {
    open: boolean;
    title: string;
    description: string | undefined;
    confirmLabel: string;
    cancelLabel: string;
    destructive: boolean;
};

const defaults = {
    description: undefined,
    confirmLabel: 'Confirm',
    cancelLabel: 'Cancel',
    destructive: false,
};

// One dialog for the whole app: ConfirmDialog sits in the app layout and reads this.
const state = reactive<ConfirmState>({ ...defaults, title: '', open: false });
let resolveAnswer: ((answer: boolean) => void) | null = null;

function settle(answer: boolean): void {
    state.open = false;
    resolveAnswer?.(answer);
    resolveAnswer = null;
}

/**
 * Ask before a destructive or hard-to-undo action. Resolves true on confirm,
 * false on cancel, Escape, or when a newer question replaces it.
 *
 *     const { confirm } = useConfirm();
 *     if (await confirm({ title: 'Delete this draft?', destructive: true })) { ... }
 */
function confirm(options: ConfirmOptions): Promise<boolean> {
    settle(false);
    Object.assign(state, defaults, options, { open: true });

    return new Promise((resolve) => {
        resolveAnswer = resolve;
    });
}

export function useConfirm(): {
    confirm: (options: ConfirmOptions) => Promise<boolean>;
} {
    return { confirm };
}

/** For ConfirmDialog only. */
export function useConfirmDialogState(): {
    state: Readonly<ConfirmState>;
    settle: (answer: boolean) => void;
} {
    return { state: readonly(state), settle };
}
