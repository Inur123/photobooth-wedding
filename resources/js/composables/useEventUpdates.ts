import { onMounted, onUnmounted } from 'vue';
import { getEcho } from '@/lib/echo';

export function useEventUpdates(
    slug: string,
    enabled: () => boolean,
    refresh: () => void,
) {
    let interval: ReturnType<typeof setInterval> | undefined;
    let timer: ReturnType<typeof setTimeout> | undefined;
    const name = 'events.' + slug;
    function update() {
        if (enabled() && !document.hidden) refresh();
    }
    function notify() {
        if (timer) return;
        timer = setTimeout(() => {
            timer = undefined;
            update();
        }, 300);
    }
    onMounted(() => {
        const echo = getEcho();
        const channel = echo?.channel(name);
        for (const event of [
            'ContributionCreated',
            'ContributionUpdated',
            'ContributionDeleted',
            'EventStatusUpdated',
        ]) {
            channel?.listen('.' + event, notify);
        }
        interval = setInterval(update, echo ? 60000 : 15000);
        document.addEventListener('visibilitychange', notify);
    });
    onUnmounted(() => {
        getEcho()?.leaveChannel(name);
        clearTimeout(timer);
        clearInterval(interval);
        document.removeEventListener('visibilitychange', notify);
    });
}
