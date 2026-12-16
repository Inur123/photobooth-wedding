<script setup lang="ts">
import { router, usePoll } from '@inertiajs/vue3';
import { useTimestamp } from '@vueuse/core';
import { computed, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';

import { downloadZip, prepareZip } from '@/routes/client/events';

export type ArchiveStatus =
    | { state: 'pending' | 'failed' | 'stale' }
    | { state: 'ready'; id: string; expires_at: number }
    | null;

const props = defineProps<{
    eventId: string;
    archive: ArchiveStatus;
    empty: boolean;
    expired: boolean;
}>();
const sending = ref(false);
const pending = computed(() => props.archive?.state === 'pending');
const now = useTimestamp({ interval: 1000 });
const ready = computed(() =>
    !props.expired &&
    !props.empty &&
    !sending.value &&
    props.archive?.state === 'ready' &&
    now.value < props.archive.expires_at * 1000
        ? props.archive
        : null,
);
const poll = usePoll(4000, { only: ['archive'] }, { autoStart: false });
watch(pending, (value) => (value ? poll.start() : poll.stop()), {
    immediate: true,
});

const description = computed(() => {
    if (props.expired) return 'Masa aktif galeri sudah berakhir.';
    if (props.empty) return 'Belum ada kiriman yang disetujui.';
    if (pending.value || sending.value) return 'Arsip sedang disiapkan.';
    if (props.archive?.state === 'failed')
        return 'Arsip belum lengkap. Periksa ketersediaan media dan batas ekspor 2 GB.';
    if (ready.value) return 'Arsip tersedia selama 15 menit sejak dibuat.';
    if (props.archive)
        return 'Arsip sebelumnya sudah tidak berlaku. Siapkan ulang ZIP untuk mengunduh kiriman terbaru.';
    return 'Arsip berisi foto, video, rekaman suara, dan ucapan yang disetujui. Ukuran maksimal 2 GB.';
});

function prepare() {
    sending.value = true;
    router.post(
        prepareZip.url(props.eventId),
        {},
        {
            preserveScroll: true,
            only: ['archive'],
            onFinish: () => {
                sending.value = false;
            },
        },
    );
}
</script>

<template>
    <div class="space-y-2">
        <Button v-if="ready" as-child class="min-h-11 w-full">
            <a
                :href="
                    downloadZip.url(eventId, { query: { archive: ready.id } })
                "
                >Unduh ZIP</a
            >
        </Button>
        <Button
            class="min-h-11 w-full"
            :variant="ready ? 'outline' : 'default'"
            :disabled="expired || empty || sending || pending"
            @click="prepare"
        >
            {{
                pending || sending
                    ? 'Menyiapkan ZIP…'
                    : archive
                      ? 'Siapkan ulang ZIP'
                      : 'Siapkan ZIP'
            }}
        </Button>
        <p class="text-sm text-muted-foreground" role="status">
            {{ description }}
        </p>
    </div>
</template>
