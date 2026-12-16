<script setup lang="ts">
import { formatCount } from '@/lib/utils';
import DashboardPagination, {
    type PageInfo,
} from '@/components/DashboardPagination.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    CalendarDays,
    Camera,
    ExternalLink,
    Images,
    Plus,
    Sparkles,
} from '@lucide/vue';
import { dashboard } from '@/routes';
import { index as packages } from '@/routes/client/packages';
import { computed } from 'vue';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

const page = usePage();
const user = computed(
    () => page.props.auth.user as { name: string; email: string },
);

type EventItem = {
    id: string;
    slug: string;
    party_one_name: string;
    party_two_name: string | null;
    event_date: string | null;
    venue: string | null;
    status: string;
    package_name: string;
    contribution_count: number;
};

defineProps<{
    events: EventItem[];
    pagination: PageInfo;
    stats: { active: number; contributions: number };
}>();

const statusLabel: Record<string, string> = {
    draft: 'Draft',
    active: 'Aktif',
    closed: 'Selesai',
    expired: 'Kadaluarsa',
};

const statusClass: Record<string, string> = {
    draft: 'bg-mist text-muted-foreground',
    active: 'bg-emerald-100 text-emerald-800',
    closed: 'bg-lav text-ink',
    expired: 'bg-ink/8 text-ink/40',
};

const greeting = computed(() => {
    const h = new Date().getHours();
    if (h < 11) return 'Selamat pagi';
    if (h < 15) return 'Selamat siang';
    if (h < 18) return 'Selamat sore';
    return 'Selamat malam';
});
</script>

<template>
    <Head title="Dashboard" />

    <div
        class="@container flex flex-col gap-5 p-4 wrap-anywhere sm:gap-6 sm:p-6"
    >
        <!-- Welcome banner -->
        <div class="rounded-2xl bg-ink px-5 py-5 text-cream @lg:px-8 @lg:py-7">
            <div>
                <p class="text-sm text-cream/60">{{ greeting }},</p>
                <h1 class="mt-1 text-2xl font-bold sm:text-3xl">
                    {{ user.name }} <span class="text-coral">👋</span>
                </h1>
                <p class="mt-2 max-w-md text-sm text-cream/70">
                    Kelola photobooth digital acaramu dari sini. Semua momen
                    tamu tersimpan rapi di satu galeri.
                </p>
            </div>
        </div>

        <!-- Quick stats -->
        <div class="grid grid-cols-3 gap-2 @lg:gap-4">
            <div class="rounded-xl border bg-card p-2.5 shadow-xs @lg:p-5">
                <div
                    class="hidden size-10 place-items-center rounded-xl bg-coral/10 text-coral-deep @lg:grid"
                >
                    <CalendarDays class="size-5" />
                </div>
                <p
                    class="text-lg font-bold tabular-nums @sm:text-xl @lg:mt-3 @lg:text-2xl"
                >
                    {{ formatCount(pagination.total) }}
                </p>
                <p class="text-xs text-muted-foreground @lg:text-sm">
                    Total acara
                </p>
            </div>
            <div class="rounded-xl border bg-card p-2.5 shadow-xs @lg:p-5">
                <div
                    class="hidden size-10 place-items-center rounded-xl bg-lav text-ink @lg:grid"
                >
                    <Camera class="size-5" />
                </div>
                <p
                    class="text-lg font-bold tabular-nums @sm:text-xl @lg:mt-3 @lg:text-2xl"
                >
                    {{ formatCount(stats.active) }}
                </p>
                <p class="text-xs text-muted-foreground @lg:text-sm">
                    Acara aktif
                </p>
            </div>
            <div class="rounded-xl border bg-card p-2.5 shadow-xs @lg:p-5">
                <div
                    class="hidden size-10 place-items-center rounded-xl bg-peach/60 text-coral-deep @lg:grid"
                >
                    <Images class="size-5" />
                </div>
                <p
                    class="text-lg font-bold tabular-nums @sm:text-xl @lg:mt-3 @lg:text-2xl"
                >
                    {{ formatCount(stats.contributions) }}
                </p>
                <p class="text-xs text-muted-foreground @lg:text-sm">
                    Kiriman tamu
                </p>
            </div>
        </div>

        <!-- Events list -->
        <div>
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-lg font-bold">Acaramu</h2>
                <Link
                    v-if="events?.length"
                    :href="packages()"
                    class="inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm shadow-coral/30 transition hover:bg-coral-deep"
                >
                    <Plus class="size-4" />
                    Pesan acara
                </Link>
            </div>

            <!-- Empty state -->
            <div
                v-if="!events || events.length === 0"
                class="flex flex-col items-center justify-center rounded-3xl bg-white px-6 py-16 text-center shadow-sm ring-1 ring-ink/5"
            >
                <div
                    class="grid size-16 place-items-center rounded-2xl bg-coral/10 text-coral-deep"
                >
                    <Sparkles class="size-8" />
                </div>
                <h3 class="mt-5 text-xl font-bold">Belum ada acara</h3>
                <p class="mt-2 max-w-xs text-sm text-muted-foreground">
                    Mulai dengan memesan paket photobooth digital untuk acaramu.
                </p>
                <Link
                    :href="packages()"
                    class="mt-6 inline-flex items-center gap-2 rounded-full bg-ink px-6 py-3 text-sm font-semibold text-cream transition hover:bg-void"
                >
                    <Plus class="size-4" />
                    Pesan sekarang
                </Link>
            </div>

            <!-- Event cards -->
            <div
                v-else
                class="grid grid-cols-1 gap-4 @min-[39rem]:grid-cols-2 @min-[60rem]:grid-cols-3"
            >
                <article
                    v-for="ev in events"
                    :key="ev.id"
                    class="flex min-w-0 flex-col rounded-2xl border bg-card p-4 shadow-xs @lg:p-5"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h3
                                class="notranslate leading-tight font-bold"
                                translate="no"
                            >
                                {{ ev.party_one_name
                                }}<span v-if="ev.party_two_name"
                                    >&nbsp;&amp; {{ ev.party_two_name }}</span
                                >
                            </h3>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                {{ ev.venue ?? '—' }}
                            </p>
                        </div>
                        <span
                            class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold"
                            :class="statusClass[ev.status] ?? 'bg-mist'"
                        >
                            {{ statusLabel[ev.status] ?? ev.status }}
                        </span>
                    </div>

                    <div
                        class="mt-4 mb-4 flex flex-wrap items-center gap-3 text-xs text-muted-foreground"
                    >
                        <span class="flex items-center gap-1">
                            <CalendarDays class="size-3.5" />
                            {{
                                ev.event_date
                                    ? new Date(
                                          ev.event_date,
                                      ).toLocaleDateString('id-ID', {
                                          day: 'numeric',
                                          month: 'short',
                                          year: 'numeric',
                                      })
                                    : '—'
                            }}
                        </span>
                        <span class="flex items-center gap-1">
                            <Images class="size-3.5" />
                            {{ formatCount(ev.contribution_count) }} kiriman
                        </span>
                    </div>

                    <div
                        class="mt-auto flex flex-wrap items-center justify-between gap-2 border-t border-ink/5 pt-3"
                    >
                        <span
                            class="text-xs font-medium text-muted-foreground"
                            >{{ ev.package_name }}</span
                        >
                        <div class="flex items-center gap-2">
                            <Link
                                :href="`/my-events/${ev.id}`"
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primary px-3 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-coral-deep"
                            >
                                Kelola Acara
                            </Link>
                            <a
                                v-if="ev.status !== 'expired'"
                                :href="`/e/${ev.slug}`"
                                target="_blank"
                                class="inline-flex size-11 items-center justify-center gap-1 rounded-full bg-ink/5 text-xs font-semibold text-ink transition hover:bg-ink/10"
                                title="Buka Photobooth Tamu"
                            >
                                <ExternalLink class="size-3.5" />
                            </a>
                        </div>
                    </div>
                </article>
            </div>
            <DashboardPagination
                class="mt-4"
                :pagination="pagination"
                label="acara"
                @change="router.get(dashboard.url(), { page: $event })"
            />
        </div>
    </div>
</template>
