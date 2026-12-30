import { readonly, ref } from 'vue';
import type { Ref } from 'vue';
import { toast } from 'vue-sonner';

/** The name the server gave the file, from its Content-Disposition header. */
function fileName(response: Response): string {
    const header = response.headers.get('Content-Disposition') ?? '';

    return /filename="([^"]+)"/.exec(header)?.[1] ?? 'export';
}

/** The server's reason, when it gave one the person can act on. */
async function reason(response: Response): Promise<string> {
    if (response.status === 422) {
        const data = (await response.json()) as { message?: string };

        if (data.message) {
            return data.message;
        }
    }

    return 'The file could not be made. Reload the page and try again.';
}

/**
 * Downloads a file the server has to make first. A plain link shows no sign of the wait and leaves
 * the page when the server refuses; this one has a `busy` state and says why in a toast.
 */
export function useFileDownload(): {
    busy: Readonly<Ref<boolean>>;
    download: (url: string) => Promise<void>;
} {
    const busy = ref(false);

    async function download(url: string): Promise<void> {
        busy.value = true;

        try {
            const response = await fetch(url, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });

            if (!response.ok) {
                toast.error(await reason(response));

                return;
            }

            const link = document.createElement('a');
            link.href = URL.createObjectURL(await response.blob());
            link.download = fileName(response);
            link.click();
            // Some browsers read the file after the click, so it is let go a little later.
            setTimeout(() => URL.revokeObjectURL(link.href), 10_000);
        } catch {
            toast.error(
                'The file could not be downloaded. Check your connection and try again.',
            );
        } finally {
            busy.value = false;
        }
    }

    return { busy: readonly(busy), download };
}
