<script setup lang="ts">
import { formatCount } from '@/lib/utils';
import DashboardPagination, {
    type PageInfo,
} from '@/components/DashboardPagination.vue';
import { Input } from '@/components/ui/input';
import { useDebounceFn } from '@vueuse/core';
import { index } from '@/routes/contributions';
import { Head, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Calendar,
    Check,
    ChevronRight,
    EyeOff,
    FolderOpen,
    MapPin,
    Trash2,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Moderasi Kiriman', href: '/contributions' },
        ],
    },
});

type EventCardItem = {
    id: string;
    slug: string;
    party_one_name: string;
    party_two_name: string | null;
    event_date: string | null;
    venue: string | null;
    status: string;
    cover_url: string | null;
    total_count: number;
    approved_count: number;
    hidden_count: number;
};

type ContributionRow = {
    id: string;
    type: string;
    guest_name: string | null;
    is_approved: boolean;
    file_url: string | null;
    thumbnail_url: string | null;
    visibility: 'public' | 'private';
    message: string | null;
    created_at: string;
};

const props = defineProps<{
    search: string;
    events?: EventCardItem[];
    selectedEventId?: string | null;
    pagination: PageInfo | null;
    eventPage: number;
    contributions?: PageInfo & { data: ContributionRow[] };
    filter?: string;
    counts?: {
        all: number;
        approved: number;
        hidden: number;
    };
}>();

const searchQuery = ref(props.search);
const searchEvents = useDebounceFn(() => {
    router.get(
        index.url(),
        { search: searchQuery.value.trim() || undefined },
        { replace: true, preserveState: true, preserveScroll: true },
    );
}, 300);

const activeFilter = computed(() => props.filter ?? 'all');

const selectedEvent = computed(
    () => props.events?.find((ev) => ev.id === props.selectedEventId) ?? null,
);

const statusVariant: Record<
    string,
    'default' | 'secondary' | 'destructive' | 'outline'
> = {
    draft: 'secondary',
    active: 'default',
    closed: 'outline',
    expired: 'destructive',
};

const statusLabel: Record<string, string> = {
    draft: 'Draft',
    active: 'Aktif',
    closed: 'Selesai',
    expired: 'Kadaluarsa',
};

const typeLabel: Record<string, string> = {
    photo: 'Foto',
    video: 'Video',
    voice: 'Suara',
    wish: 'Ucapan',
};

const filterTabs = computed(() => [
    {
        key: 'all',
        label: 'Semua Kiriman',
        count: props.counts?.all ?? props.contributions?.total ?? 0,
    },
    {
        key: 'approved',
        label: 'Disetujui',
        count: props.counts?.approved ?? 0,
    },
    {
        key: 'hidden',
        label: 'Disembunyikan',
        count: props.counts?.hidden ?? 0,
    },
]);

function showEvents(page: number) {
    router.get(index.url(), { search: props.search || undefined, page });
}

function showContributions(event: string, filter = 'all', page = 1) {
    router.get(
        index.url(),
        {
            event,
            filter,
            page,
            search: props.search || undefined,
            eventPage: props.eventPage,
        },
        { replace: Boolean(props.selectedEventId) },
    );
}

function approve(id: string) {
    router.patch(`/contributions/${id}/approve`, {}, { preserveScroll: true });
}

function reject(id: string) {
    router.patch(`/contributions/${id}/reject`, {}, { preserveScroll: true });
}

function destroy(id: string) {
    router.delete(`/contributions/${id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Moderasi Kiriman" />

    <div class="@container flex flex-col gap-5 p-4 wrap-anywhere sm:p-6">
        <!-- TAMPILAN 1: DAFTAR CARD ACARA (Saat belum memilih acara) -->
        <template v-if="!selectedEventId">
            <header>
                <h1 class="text-2xl font-bold tracking-tight text-foreground">
                    Moderasi Kiriman Tamu
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Pilih acara di bawah ini untuk meninjau dan memoderasi foto,
                    video, pesan suara, maupun ucapan tamu.
                </p>
            </header>

            <Input
                v-model="searchQuery"
                type="search"
                aria-label="Cari acara"
                placeholder="Cari acara atau lokasi"
                class="max-w-md"
                @input="searchEvents()"
            />
            <div
                v-if="events && events.length > 0"
                class="grid grid-cols-1 gap-4 @min-[39rem]:grid-cols-2 @min-[60rem]:grid-cols-3"
            >
                <button
                    v-for="ev in events"
                    :key="ev.id"
                    type="button"
                    class="group flex flex-col justify-between rounded-2xl border border-border bg-card p-5 text-left shadow-xs transition hover:border-primary/40 hover:shadow-md focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    @click="showContributions(ev.id)"
                >
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <div
                                    class="flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-border bg-muted font-semibold text-foreground"
                                >
                                    <img
                                        v-if="ev.cover_url"
                                        :src="ev.cover_url"
                                        :alt="ev.party_one_name"
                                        class="size-full object-cover"
                                    />
                                    <span
                                        v-else
                                        class="notranslate text-sm"
                                        translate="no"
                                    >
                                        {{ ev.party_one_name[0]
                                        }}{{ ev.party_two_name?.[0] ?? '' }}
                                    </span>
                                </div>
                                <div class="min-w-0">
                                    <h2
                                        class="notranslate line-clamp-2 text-base font-bold text-foreground group-hover:text-primary"
                                        translate="no"
                                    >
                                        {{ ev.party_one_name }}
                                        <span v-if="ev.party_two_name">
                                            &amp; {{ ev.party_two_name }}
                                        </span>
                                    </h2>
                                    <p
                                        class="truncate text-xs text-muted-foreground"
                                    >
                                        /e/{{ ev.slug }}
                                    </p>
                                </div>
                            </div>

                            <Badge
                                :variant="
                                    statusVariant[ev.status] ?? 'secondary'
                                "
                                class="shrink-0"
                            >
                                {{ statusLabel[ev.status] ?? ev.status }}
                            </Badge>
                        </div>

                        <div
                            class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted-foreground"
                        >
                            <span
                                v-if="ev.event_date"
                                class="inline-flex items-center gap-1"
                            >
                                <Calendar class="size-3.5" aria-hidden="true" />
                                {{
                                    new Date(ev.event_date).toLocaleDateString(
                                        'id-ID',
                                        {
                                            day: 'numeric',
                                            month: 'short',
                                            year: 'numeric',
                                        },
                                    )
                                }}
                            </span>
                            <span
                                v-if="ev.venue"
                                class="inline-flex items-center gap-1 truncate"
                            >
                                <MapPin class="size-3.5" aria-hidden="true" />
                                {{ ev.venue }}
                            </span>
                        </div>
                    </div>

                    <div
                        class="mt-5 flex items-center justify-between border-t border-border/60 pt-3.5"
                    >
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <Badge variant="secondary" class="font-semibold">
                                {{ formatCount(ev.total_count) }} Kiriman
                            </Badge>
                            <span class="text-muted-foreground">
                                {{ formatCount(ev.approved_count) }} disetujui
                            </span>
                            <span
                                v-if="ev.hidden_count > 0"
                                class="font-medium text-destructive"
                            >
                                ·
                                {{ formatCount(ev.hidden_count) }} disembunyikan
                            </span>
                        </div>

                        <ChevronRight
                            class="size-4 shrink-0 text-muted-foreground transition-transform group-hover:translate-x-0.5 group-hover:text-primary"
                            aria-hidden="true"
                        />
                    </div>
                </button>
            </div>

            <div
                v-else
                class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-border bg-card px-6 py-14 text-center"
            >
                <FolderOpen
                    class="size-10 text-muted-foreground/60"
                    aria-hidden="true"
                />
                <p class="mt-3 text-sm font-medium text-foreground">
                    {{
                        search
                            ? 'Acara tidak ditemukan'
                            : 'Belum ada acara yang dibuat'
                    }}
                </p>
                <p v-if="!search" class="mt-1 text-xs text-muted-foreground">
                    Buat acara terlebih dahulu untuk mulai menerima kiriman
                    tamu.
                </p>
            </div>
            <DashboardPagination
                v-if="pagination"
                :pagination="pagination"
                label="acara"
                @change="showEvents"
            />
        </template>

        <!-- TAMPILAN 2: DAFTAR KIRIMAN UNTUK ACARA YANG DIPILIH -->
        <template v-else-if="contributions">
            <header
                class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        class="mb-1 -ml-2 h-8 px-2 text-xs text-muted-foreground hover:text-foreground"
                        @click="showEvents(eventPage)"
                    >
                        <ArrowLeft class="mr-1.5 size-3.5" aria-hidden="true" />
                        Kembali ke Daftar Acara
                    </Button>
                    <h1
                        class="notranslate text-2xl font-bold tracking-tight text-foreground"
                        translate="no"
                    >
                        <template v-if="selectedEvent">
                            {{ selectedEvent.party_one_name }}
                            <span v-if="selectedEvent.party_two_name">
                                &amp; {{ selectedEvent.party_two_name }}
                            </span>
                        </template>
                        <template v-else>Moderasi Kiriman Tamu</template>
                    </h1>
                    <p class="mt-0.5 text-sm text-muted-foreground">
                        Kelola dan moderasi seluruh kiriman tamu untuk acara
                        ini.
                    </p>
                </div>
            </header>

            <!-- Filter Tabs -->
            <div
                class="flex flex-wrap items-center gap-2 border-b border-border/70 pb-3"
                role="tablist"
                aria-label="Filter status kiriman"
            >
                <Button
                    v-for="tab in filterTabs"
                    :key="tab.key"
                    type="button"
                    role="tab"
                    :aria-selected="activeFilter === tab.key"
                    :variant="activeFilter === tab.key ? 'default' : 'outline'"
                    size="sm"
                    class="h-10 rounded-full px-3 text-xs font-medium @min-[40rem]:text-sm"
                    @click="showContributions(selectedEventId, tab.key)"
                >
                    {{ tab.label }} ({{ formatCount(tab.count) }})
                </Button>
            </div>

            <div
                class="overflow-hidden rounded-2xl border border-border bg-card shadow-xs"
            >
                <div class="divide-y divide-border/60">
                    <div
                        v-for="c in contributions.data"
                        :key="c.id"
                        class="flex flex-col gap-3.5 p-3.5 sm:p-5 @min-[43rem]:flex-row @min-[43rem]:items-center @min-[43rem]:justify-between"
                    >
                        <div
                            class="flex min-w-0 flex-1 items-start gap-3 sm:gap-4"
                        >
                            <a
                                v-if="c.file_url && c.type === 'photo'"
                                :href="c.file_url"
                                target="_blank"
                                class="shrink-0 overflow-hidden rounded-xl border border-border bg-muted"
                            >
                                <img
                                    :src="c.thumbnail_url || c.file_url"
                                    loading="lazy"
                                    :alt="`Foto kiriman ${c.guest_name || 'Tamu'}`"
                                    width="56"
                                    height="56"
                                    class="size-14 object-cover sm:size-16"
                                />
                            </a>

                            <div class="min-w-0 flex-1">
                                <div
                                    class="flex flex-wrap items-center gap-1.5 sm:gap-2"
                                >
                                    <Badge
                                        variant="outline"
                                        class="px-2 py-0 text-[11px]"
                                    >
                                        {{ typeLabel[c.type] ?? c.type }}
                                    </Badge>
                                    <Badge
                                        variant="outline"
                                        class="px-2 py-0 text-[11px]"
                                    >
                                        {{
                                            c.visibility === 'private'
                                                ? 'Privat'
                                                : 'Publik'
                                        }}
                                    </Badge>
                                    <Badge
                                        :variant="
                                            c.is_approved
                                                ? 'default'
                                                : 'secondary'
                                        "
                                        class="px-2 py-0 text-[11px]"
                                    >
                                        {{
                                            c.is_approved
                                                ? c.visibility === 'private'
                                                    ? 'Disetujui'
                                                    : 'Tampil di Galeri'
                                                : 'Disembunyikan'
                                        }}
                                    </Badge>
                                    <span
                                        class="notranslate text-xs font-medium text-foreground"
                                        translate="no"
                                    >
                                        Oleh:
                                        {{ c.guest_name || 'Tamu Tanpa Nama' }}
                                    </span>
                                </div>

                                <p
                                    v-if="c.message"
                                    class="mt-1 text-sm whitespace-pre-line text-muted-foreground"
                                >
                                    {{ c.message }}
                                </p>

                                <div
                                    class="mt-1 flex flex-wrap items-center gap-2 text-[11px] text-muted-foreground sm:gap-3 sm:text-xs"
                                >
                                    <span>{{
                                        new Date(c.created_at).toLocaleString(
                                            'id-ID',
                                        )
                                    }}</span>
                                    <a
                                        v-if="c.file_url"
                                        :href="c.file_url"
                                        target="_blank"
                                        class="inline-flex min-h-11 items-center font-medium text-foreground underline underline-offset-4"
                                    >
                                        Lihat Berkas Media
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div
                            class="flex items-center gap-2 border-t border-border/40 pt-2 @min-[43rem]:shrink-0 @min-[43rem]:border-0 @min-[43rem]:pt-0"
                        >
                            <Button
                                v-if="!c.is_approved"
                                type="button"
                                variant="outline"
                                size="sm"
                                class="h-10 flex-1 text-xs @min-[43rem]:flex-initial"
                                @click="approve(c.id)"
                            >
                                <Check
                                    class="mr-1.5 size-3.5"
                                    aria-hidden="true"
                                />
                                {{
                                    c.visibility === 'private'
                                        ? 'Setujui'
                                        : 'Tampilkan'
                                }}
                            </Button>
                            <Button
                                v-else
                                type="button"
                                variant="outline"
                                size="sm"
                                class="h-10 flex-1 text-xs @min-[43rem]:flex-initial"
                                @click="reject(c.id)"
                            >
                                <EyeOff
                                    class="mr-1.5 size-3.5"
                                    aria-hidden="true"
                                />
                                Sembunyikan
                            </Button>
                            <ConfirmDeleteDialog
                                title="Hapus kiriman tamu?"
                                description="Berkas dan data kiriman ini akan dihapus permanen dan tidak dapat dipulihkan."
                                @confirm="destroy(c.id)"
                            >
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    class="h-10 text-xs text-destructive hover:bg-destructive/10 hover:text-destructive"
                                >
                                    <Trash2
                                        class="size-3.5 sm:size-4"
                                        aria-hidden="true"
                                    />
                                    Hapus
                                </Button>
                            </ConfirmDeleteDialog>
                        </div>
                    </div>

                    <div
                        v-if="contributions.data.length === 0"
                        class="px-5 py-12 text-center text-sm text-muted-foreground"
                    >
                        Belum ada kiriman tamu untuk acara ini pada kategori
                        filter yang dipilih.
                    </div>
                </div>

                <DashboardPagination
                    class="px-3"
                    :pagination="contributions"
                    label="kiriman"
                    @change="
                        showContributions(selectedEventId, activeFilter, $event)
                    "
                />
            </div>
        </template>
    </div>
</template>
