import type { HttpResponse } from '@inertiajs/core';
import { onBeforeUnmount, onMounted } from 'vue';

const interval = 5 * 60 * 1000;

export function chatRetryDelay(response: HttpResponse): number | undefined {
    if (response.status !== 429) {
        return;
    }
    const value = response.headers['retry-after'];
    const seconds = Number(value);
    if (value != null && Number.isFinite(seconds) && seconds >= 0) {
        return (seconds + 1) * 1000;
    }
}

export function useChatPolling(refresh: () => Promise<number | void>): void {
    let timer: number;
    let active = true;

    async function poll(): Promise<void> {
        let delay = interval;
        try {
            delay = (await refresh()) ?? interval;
        } finally {
            if (active) {
                timer = window.setTimeout(() => void poll(), delay);
            }
        }
    }

    onMounted(() => {
        timer = window.setTimeout(() => void poll(), interval);
    });
    onBeforeUnmount(() => {
        active = false;
        window.clearTimeout(timer);
    });
}
