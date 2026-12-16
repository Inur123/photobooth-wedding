<script setup lang="ts">
import { formatCount } from '@/lib/utils';
import ArchiveDownload, {
    type ArchiveStatus,
} from '@/components/ArchiveDownload.vue';
import RotateOwnerLink from '@/components/RotateOwnerLink.vue';
import DashboardPagination, {
    type PageInfo,
} from '@/components/DashboardPagination.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    CalendarDays,
    Check,
    Clock,
    Copy,
    ExternalLink,
    Eye,
    EyeOff,
    Film,
    Globe,
    Images,
    Layers,
    Lock,
    MapPin,
    Mic,
    Package as PackageIcon,
    Palette,
    Sparkles,
    Trash2,
} from '@lucide/vue';
import { computed, onMounted, onUnmounted, useTemplateRef } from 'vue';
import { toast } from 'vue-sonner';
import { getEcho } from '@/lib/echo';
import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.vue';
import ImageUpload from '@/components/ImageUpload.vue';
import InputError from '@/components/InputError.vue';
import ThemeColorSelector, {
    type CustomColorsValue,
    type ThemeOption,
} from '@/components/ThemeColorSelector.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { Spinner } from '@/components/ui/spinner';
import { eventDate } from '@/lib/eventTheme';
import { show } from '@/routes/client/events';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Kelola Acara', href: '#' },
        ],
    },
});

type PackageRecord = {
    id: string;
    name: string;
    slug: string;
    price: number;
    gallery_days: number;
    max_frames: number;
    allow_custom_theme: boolean;
    allow_zip_download: boolean;
    allow_video: boolean;
    max_video_seconds: number;
};

type EventDetail = {
    id: string;
    slug: string;
    status: string;
    party_one_name: string;
    party_two_name: string | null;
    event_date: string | null;
    venue: string | null;
    welcome_message: string | null;
    gallery_visibility: string;
    theme_id: string | null;
    custom_colors?: CustomColorsValue | null;
    cover_url: string | null;
    expires_at: string | null;
    gallery_available: boolean;
};

type ContributionItem = {
    id: string;
    type: string;
    guest_name: string | null;
    message: string | null;
    file_url: string | null;
    thumbnail_url: string | null;
    is_approved: boolean;
    visibility: 'public' | 'private';
    created_at: string;
};

const props = defineProps<{
    event: EventDetail;
    package: PackageRecord;
    themes: ThemeOption[];
    guestUrl: string;
    galleryUrl: string;
    ownerUrl: string | null;
    filter: 'all' | 'approved' | 'hidden';
    archive: ArchiveStatus;
    eventColors?: { primary: string; accent: string; neutral: string };
    allowedLayouts?: number[];
    stats: {
        total: number;
        approved: number;
        hidden: number;
    };
    contributions: PageInfo & { data: ContributionItem[] };
}>();

const initialTheme = props.themes.find(
    (t) => String(t.id) === String(props.event.theme_id ?? ''),
);

const formattedEventDate = computed(() => {
    return props.event.event_date
        ? eventDate(props.event.event_date)
        : 'Belum ditentukan';
});

const form = useForm({
    party_one_name: props.event.party_one_name ?? '',
    party_two_name: props.event.party_two_name ?? '',
    venue: props.event.venue ?? '',
    welcome_message: props.event.welcome_message ?? '',
    gallery_visibility: props.event.gallery_visibility ?? 'public',
    theme_id: props.event.theme_id ? String(props.event.theme_id) : 'none',
    use_custom_colors: Boolean(props.event.custom_colors?.primary),
    custom_colors: props.event.custom_colors
        ? { ...props.event.custom_colors }
        : initialTheme
          ? {
                primary: initialTheme.primary_color,
                accent: initialTheme.accent_color,
                neutral: initialTheme.neutral_color,
            }
          : { primary: '#1d1c29', accent: '#ff5d6c', neutral: '#f8f6f2' },
    cover: null as File | null,
    remove_cover: false,
});

function submitForm() {
    form.transform((data) => ({
        ...data,
        _method: 'put',
        theme_id:
            !props.package.allow_custom_theme ||
            data.theme_id === 'none' ||
            !data.theme_id
                ? null
                : data.theme_id,
        use_custom_colors:
            props.package.allow_custom_theme && data.use_custom_colors,
        custom_colors:
            props.package.allow_custom_theme && data.use_custom_colors
                ? data.custom_colors
                : null,
    })).post(`/my-events/${props.event.id}`, {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => form.reset('cover', 'remove_cover'),
    });
}

async function copyLink(url: string, label: string) {
    try {
        await navigator.clipboard.writeText(url);
        toast.success(`Tautan ${label} berhasil disalin ke papan klip.`);
    } catch {
        toast.error('Gagal menyalin tautan.');
    }
}

function toggleContribution(contributionId: string) {
    router.patch(
        `/my-events/${props.event.id}/contributions/${contributionId}/toggle`,
        {},
        { preserveScroll: true },
    );
}

function destroyContribution(contributionId: string) {
    router.delete(
        `/my-events/${props.event.id}/contributions/${contributionId}`,
        { preserveScroll: true },
    );
}

onMounted(() => {
    const echo = getEcho();
    if (!echo) return;

    const channel = echo.private(`events.${props.event.id}.owner`);

    const refreshContributions = () => {
        router.reload({
            only: ['contributions', 'stats', 'archive'],
        });
    };

    channel.listen('.ContributionCreated', refreshContributions);
    channel.listen('.ContributionUpdated', refreshContributions);
    channel.listen('.ContributionDeleted', refreshContributions);
});

onUnmounted(() => {
    const echo = getEcho();
    if (echo) {
        echo.leave(`events.${props.event.id}.owner`);
    }
});

const statusVariantMap: Record<
    string,
    'default' | 'secondary' | 'destructive' | 'outline'
> = {
    draft: 'secondary',
    active: 'default',
    closed: 'outline',
    expired: 'destructive',
};

const statusLabelMap: Record<string, string> = {
    draft: 'Draft (Belum Dibuka)',
    active: 'Aktif (Menerima Kiriman)',
    closed: 'Selesai (Kiriman Ditutup)',
    expired: 'Galeri Kadaluarsa',
};

function formatDate(dateStr: string | null): string {
    if (!dateStr) return 'Belum ditentukan';
    return new Date(dateStr).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        timeZone: 'Asia/Jakarta',
    });
}

function formatRelativeTime(dateStr: string): string {
    const diff = Math.floor(
        (new Date().getTime() - new Date(dateStr).getTime()) / 1000,
    );
    if (diff < 60) return 'Baru saja';
    if (diff < 3600) return `${Math.floor(diff / 60)} menit lalu`;
    if (diff < 86400) return `${Math.floor(diff / 3600)} jam lalu`;
    return `${Math.floor(diff / 86400)} hari lalu`;
}

const moderation = useTemplateRef<HTMLElement>('moderation');

function filterContributions(filter: typeof props.filter, page = 1) {
    const query = {
        ...(filter !== 'all' && { filter }),
        ...(page > 1 && { page }),
    };
    router.get(show.url(props.event.id), query, {
        onSuccess: () => moderation.value?.scrollIntoView({ block: 'start' }),
        only: ['filter', 'contributions', 'stats', 'archive'],
        preserveScroll: true,
        preserveState: true,
        replace: true,
    });
}
</script>

<template>
    <Head :title="`Kelola Acara - ${event.party_one_name}`" />

    <div class="@container flex flex-col gap-6 p-4 wrap-anywhere sm:p-6">
        <!-- Header -->
        <header
            class="flex flex-col justify-between gap-4 border-b border-border pb-5 @min-[58rem]:flex-row @min-[58rem]:items-center"
        >
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1
                        class="notranslate text-2xl font-bold tracking-tight text-foreground"
                        translate="no"
                    >
                        {{ event.party_one_name }}
                        <span v-if="event.party_two_name">
                            &amp; {{ event.party_two_name }}
                        </span>
                    </h1>
                    <Badge
                        :variant="statusVariantMap[event.status] ?? 'secondary'"
                    >
                        {{ statusLabelMap[event.status] ?? event.status }}
                    </Badge>
                </div>
                <div
                    class="mt-1.5 flex flex-wrap items-center gap-4 text-xs text-muted-foreground"
                >
                    <span class="flex items-center gap-1">
                        <CalendarDays class="size-3.5" />
                        {{ formatDate(event.event_date) }}
                    </span>
                    <span v-if="event.venue" class="flex items-center gap-1">
                        <MapPin class="size-3.5" />
                        {{ event.venue }}
                    </span>
                    <span class="flex items-center gap-1">
                        <PackageIcon class="size-3.5" />
                        Paket {{ package.name }}
                    </span>
                </div>
            </div>

            <!-- Header Quick Actions -->
            <div
                v-if="event.gallery_available"
                class="grid w-full grid-cols-1 gap-2 @min-[25rem]:grid-cols-2 @min-[58rem]:w-[26rem] @min-[58rem]:shrink-0 [&>button]:h-11"
            >
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    class="h-11 w-full justify-center"
                    @click="copyLink(guestUrl, 'photobooth tamu')"
                >
                    <Copy class="mr-1.5 size-3.5" />
                    Salin Tautan Tamu
                </Button>
                <Button
                    type="button"
                    variant="default"
                    size="sm"
                    class="h-11 w-full justify-center"
                    as-child
                >
                    <a
                        :href="guestUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <ExternalLink class="mr-1.5 size-3.5" />
                        Buka Photobooth Tamu
                    </a>
                </Button>
                <Button
                    v-if="ownerUrl"
                    type="button"
                    variant="outline"
                    size="sm"
                    class="h-11 w-full justify-center"
                    as-child
                >
                    <a
                        :href="ownerUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        title="Buka galeri pribadi dengan tautan khusus pemilik acara"
                    >
                        <Eye class="mr-1.5 size-3.5" />
                        Buka Galeri Pemilik
                    </a>
                </Button>
                <RotateOwnerLink :event-id="event.id" />
            </div>
            <p v-else class="text-sm text-muted-foreground">
                Masa aktif galeri sudah berakhir. Tautan album dan unduhan tidak
                tersedia.
            </p>
        </header>

        <!-- Main Content: 2-Column Responsive Layout -->
        <div
            class="grid grid-cols-1 gap-6 @min-[59rem]:grid-cols-12 @min-[59rem]:items-start"
        >
            <!-- Left Column: Edit Form -->
            <section class="min-w-0 space-y-6 @min-[59rem]:col-span-7">
                <form
                    class="@container rounded-2xl border border-border bg-card p-4 shadow-xs sm:p-6"
                    @submit.prevent="submitForm"
                >
                    <div class="border-b border-border pb-4">
                        <h2 class="text-base font-semibold text-foreground">
                            Informasi Acara
                        </h2>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Perbarui rincian acara yang akan tampil di halaman
                            photobooth dan galeri tamu.
                        </p>
                    </div>

                    <div class="mt-5 space-y-4">
                        <div
                            class="grid grid-cols-1 gap-4 @min-[31rem]:grid-cols-2"
                        >
                            <div class="grid gap-1.5">
                                <Label for="client-party-one">
                                    Nama Mempelai / Pihak Pertama
                                    <span class="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="client-party-one"
                                    v-model="form.party_one_name"
                                    autocomplete="off"
                                    autocorrect="off"
                                    autocapitalize="words"
                                    spellcheck="false"
                                    translate="no"
                                    data-gramm="false"
                                    placeholder="Contoh: Anisa"
                                    required
                                />
                                <InputError
                                    :message="form.errors.party_one_name"
                                />
                            </div>
                            <div class="grid gap-1.5">
                                <Label for="client-party-two">
                                    Nama Mempelai / Pihak Kedua (opsional)
                                </Label>
                                <Input
                                    id="client-party-two"
                                    v-model="form.party_two_name"
                                    autocomplete="off"
                                    autocorrect="off"
                                    autocapitalize="words"
                                    spellcheck="false"
                                    translate="no"
                                    data-gramm="false"
                                    placeholder="Contoh: Rizky"
                                />
                                <InputError
                                    :message="form.errors.party_two_name"
                                />
                            </div>
                        </div>

                        <div
                            class="grid grid-cols-1 gap-4 @min-[31rem]:grid-cols-2"
                        >
                            <div class="grid gap-1.5">
                                <div class="flex items-center justify-between">
                                    <Label for="client-event-date">
                                        Tanggal Acara
                                    </Label>
                                    <span
                                        class="flex items-center gap-1 text-[11px] text-muted-foreground"
                                    >
                                        <Lock
                                            class="size-3"
                                            aria-hidden="true"
                                        />
                                        Ditetapkan Admin
                                    </span>
                                </div>
                                <div class="relative">
                                    <Input
                                        id="client-event-date"
                                        :model-value="formattedEventDate"
                                        readonly
                                        tabindex="-1"
                                        class="cursor-default border-border bg-muted/40 pr-10 font-normal text-foreground select-none"
                                    />
                                    <CalendarDays
                                        class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground/80"
                                        aria-hidden="true"
                                    />
                                </div>
                                <p class="text-[11px] text-muted-foreground">
                                    Hubungi Admin jika ingin reschedule tanggal.
                                </p>
                            </div>
                            <div class="grid gap-1.5">
                                <div class="flex items-center justify-between">
                                    <Label for="client-venue">
                                        Lokasi / Gedung Acara
                                    </Label>
                                    <span
                                        class="text-[11px] text-muted-foreground"
                                    >
                                        Opsional
                                    </span>
                                </div>
                                <Input
                                    id="client-venue"
                                    v-model="form.venue"
                                    placeholder="Contoh: Gedung Serbaguna, Magetan"
                                />
                                <p class="text-[11px] text-muted-foreground">
                                    Nama gedung atau alamat pelaksanaan acara.
                                </p>
                                <InputError :message="form.errors.venue" />
                            </div>
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="client-notes">
                                Pesan Sambutan / Ucapan untuk Tamu
                            </Label>
                            <Textarea
                                id="client-notes"
                                v-model="form.welcome_message"
                                placeholder="Tuliskan ucapan terima kasih atau instruksi untuk tamu yang hadir..."
                                rows="3"
                            />
                            <p class="text-xs text-muted-foreground">
                                Pesan ini tampil di halaman sambutan photobooth.
                            </p>
                            <InputError
                                :message="form.errors.welcome_message"
                            />
                        </div>

                        <div class="grid gap-4 border-t border-border pt-5">
                            <div class="grid gap-1.5">
                                <Label for="client-visibility">
                                    Akses Galeri Tamu
                                </Label>
                                <Select v-model="form.gallery_visibility">
                                    <SelectTrigger id="client-visibility">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="public">
                                            Publik untuk semua tamu
                                        </SelectItem>
                                        <SelectItem value="private">
                                            Privat untuk pemilik
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <InputError
                                    :message="form.errors.gallery_visibility"
                                />
                            </div>

                            <ThemeColorSelector
                                id-prefix="client-theme"
                                :allow-custom-theme="package.allow_custom_theme"
                                :themes="themes"
                                :theme-id="form.theme_id"
                                :use-custom-colors="form.use_custom_colors"
                                :custom-colors="form.custom_colors"
                                :theme-error="form.errors.theme_id"
                                :custom-colors-root-error="
                                    (form.errors as Record<string, string>)
                                        .custom_colors
                                "
                                :custom-colors-errors="{
                                    primary: (
                                        form.errors as Record<string, string>
                                    )['custom_colors.primary'],
                                    accent: (
                                        form.errors as Record<string, string>
                                    )['custom_colors.accent'],
                                    neutral: (
                                        form.errors as Record<string, string>
                                    )['custom_colors.neutral'],
                                }"
                                @update:theme-id="form.theme_id = $event"
                                @update:use-custom-colors="
                                    form.use_custom_colors = $event
                                "
                                @update:custom-colors="
                                    form.custom_colors = $event
                                "
                            />

                            <div class="grid gap-1.5">
                                <Label>Foto Sampul Acara</Label>
                                <ImageUpload
                                    v-model="form.cover"
                                    v-model:removed="form.remove_cover"
                                    :existing-url="event.cover_url"
                                    label="Foto sampul acara"
                                />
                                <p class="text-xs text-muted-foreground">
                                    Digunakan sebagai latar sambutan dan foto
                                    profil acara.
                                </p>
                                <InputError :message="form.errors.cover" />
                            </div>
                        </div>
                    </div>

                    <div
                        class="mt-6 flex flex-col items-stretch justify-between gap-3 border-t border-border pt-4 sm:flex-row sm:items-center"
                    >
                        <p
                            class="text-center text-xs text-muted-foreground sm:text-left"
                        >
                            Paket layanan dan status acara dikelola oleh Admin.
                        </p>
                        <Button
                            type="submit"
                            :disabled="form.processing"
                            class="h-11 w-full justify-center sm:w-auto"
                        >
                            <Spinner v-if="form.processing" class="mr-2" />
                            {{
                                form.processing
                                    ? 'Menyimpan...'
                                    : 'Simpan Perubahan'
                            }}
                        </Button>
                    </div>
                </form>
            </section>

            <!-- Right Column: Package Info & Moderation -->
            <aside class="min-w-0 space-y-6 @min-[59rem]:col-span-5">
                <!-- Package Details Card -->
                <div
                    class="@container rounded-2xl border border-border bg-card p-4 shadow-xs sm:p-6"
                >
                    <div
                        class="flex flex-wrap items-start justify-between gap-3"
                    >
                        <div>
                            <span
                                class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                            >
                                Paket Layanan Anda
                            </span>
                            <h2
                                class="mt-0.5 text-xl font-bold text-foreground"
                            >
                                Paket {{ package.name }}
                            </h2>
                        </div>
                        <Badge
                            variant="outline"
                            class="border-primary/20 bg-primary/5 text-primary"
                        >
                            {{ statusLabelMap[event.status] ?? event.status }}
                        </Badge>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-3 text-xs">
                        <div
                            class="rounded-xl border border-border bg-muted/20 p-3"
                        >
                            <div
                                class="flex items-center gap-1.5 font-medium text-foreground"
                            >
                                <Clock class="size-3.5 text-primary" />
                                Masa Aktif
                            </div>
                            <p class="mt-1 font-semibold text-foreground">
                                {{ package.gallery_days }} Hari
                            </p>
                            <p class="mt-0.5 text-[11px] text-muted-foreground">
                                Exp: {{ formatDate(event.expires_at) }}
                            </p>
                        </div>

                        <div
                            class="rounded-xl border border-border bg-muted/20 p-3"
                        >
                            <div
                                class="flex items-center gap-1.5 font-medium text-foreground"
                            >
                                <Layers class="size-3.5 text-primary" />
                                Pilihan Layout
                            </div>
                            <p class="mt-1 font-semibold text-foreground">
                                {{
                                    package.max_frames <= 1
                                        ? '1 Pose'
                                        : `1–${package.max_frames} Pose`
                                }}
                            </p>
                            <p class="mt-0.5 text-[11px] text-muted-foreground">
                                Bingkai otomatis acara
                            </p>
                        </div>
                    </div>

                    <!-- Pilihan Layout & Media Tamu -->
                    <div class="mt-4 border-t border-border pt-3.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-foreground">
                                Layout &amp; Media Tamu
                            </span>
                            <Badge variant="outline" class="text-[10px]">
                                Otomatis Sesuai Paket
                            </Badge>
                        </div>

                        <div class="mt-2.5 flex flex-wrap gap-1.5">
                            <Badge
                                v-for="count in allowedLayouts ?? [1]"
                                :key="count"
                                variant="secondary"
                                class="text-[11px]"
                            >
                                {{ count === 1 ? '1 Pose' : `${count} Pose` }}
                            </Badge>
                            <Badge
                                :variant="
                                    package.allow_video ? 'default' : 'outline'
                                "
                                class="text-[11px]"
                            >
                                {{
                                    package.allow_video
                                        ? `Video (maks ${package.max_video_seconds} dtk)`
                                        : 'Tanpa Video'
                                }}
                            </Badge>
                        </div>
                        <p class="mt-2 text-xs text-muted-foreground">
                            Bingkai photobooth otomatis mengikuti warna tema
                            acara. Tamu dapat mengirim foto berbingkai (maks 4
                            MB), voice note (maks 60 dtk), dan ucapan.
                        </p>
                    </div>

                    <!-- ZIP Download Feature -->
                    <div class="mt-4 border-t border-border pt-4">
                        <template v-if="package.allow_zip_download">
                            <ArchiveDownload
                                :event-id="event.id"
                                :archive="archive"
                                :empty="!stats.approved"
                                :expired="!event.gallery_available"
                            />
                        </template>
                        <div
                            v-else
                            class="flex items-start gap-2.5 rounded-xl border border-dashed border-border bg-muted/30 p-3.5"
                        >
                            <Lock
                                class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                            />
                            <div class="text-xs text-muted-foreground">
                                <p class="font-semibold text-foreground">
                                    Unduh Arsip ZIP Belum Tersedia
                                </p>
                                <p class="mt-0.5 leading-relaxed">
                                    Fitur unduh ZIP seluruh foto beresolusi
                                    tinggi tersedia di paket Plus dan Full.
                                    Hubungi admin kami untuk peningkatan paket.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Guest Photo Moderation Card -->
                <div
                    ref="moderation"
                    class="@container scroll-mt-20 rounded-2xl border border-border bg-card p-4 shadow-xs sm:p-6"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-2 border-b border-border pb-4"
                    >
                        <div>
                            <h2 class="text-base font-semibold text-foreground">
                                Moderasi Momen Tamu
                            </h2>
                            <p class="text-xs text-muted-foreground">
                                {{ formatCount(stats.total) }} kiriman ·
                                {{ formatCount(stats.approved) }} disetujui ·
                                {{ formatCount(stats.hidden) }} disembunyikan
                            </p>
                        </div>
                        <Button
                            v-if="event.gallery_available"
                            type="button"
                            variant="ghost"
                            size="sm"
                            as-child
                        >
                            <a :href="galleryUrl" target="_blank">
                                <Eye class="mr-1.5 size-3.5" />
                                Galeri
                            </a>
                        </Button>
                    </div>

                    <!-- Filter Tabs -->
                    <div class="mt-4 flex flex-wrap gap-1.5">
                        <Button
                            type="button"
                            size="sm"
                            :variant="filter === 'all' ? 'default' : 'outline'"
                            class="min-h-11 text-xs"
                            :aria-pressed="filter === 'all'"
                            @click="filterContributions('all')"
                        >
                            Semua ({{ formatCount(stats.total) }})
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            :variant="
                                filter === 'approved' ? 'default' : 'outline'
                            "
                            class="min-h-11 text-xs"
                            :aria-pressed="filter === 'approved'"
                            @click="filterContributions('approved')"
                        >
                            Disetujui ({{ formatCount(stats.approved) }})
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            :variant="
                                filter === 'hidden' ? 'default' : 'outline'
                            "
                            class="min-h-11 text-xs"
                            :aria-pressed="filter === 'hidden'"
                            @click="filterContributions('hidden')"
                        >
                            Disembunyikan ({{ formatCount(stats.hidden) }})
                        </Button>
                    </div>

                    <!-- Empty state -->
                    <div
                        v-if="!contributions.data.length"
                        class="flex flex-col items-center justify-center py-10 text-center text-xs text-muted-foreground"
                    >
                        <Images class="size-8 text-muted-foreground/40" />
                        <p class="mt-2 font-medium">
                            {{
                                stats.total
                                    ? 'Tidak ada kiriman dengan status ini.'
                                    : 'Belum ada kiriman tamu'
                            }}
                        </p>
                        <p
                            v-if="!stats.total && event.gallery_available"
                            class="mt-0.5 text-muted-foreground/80"
                        >
                            Bagikan tautan acara agar tamu dapat mengirimkan
                            foto dan ucapan mereka.
                        </p>
                    </div>

                    <!-- Contribution Items Grid -->
                    <div v-else class="mt-4 space-y-3">
                        <article
                            v-for="c in contributions.data"
                            :key="c.id"
                            class="grid grid-cols-[auto_minmax(0,1fr)] items-start gap-3 rounded-xl border border-border bg-card p-3 transition hover:bg-muted/10"
                        >
                            <!-- Thumbnail -->
                            <a
                                v-if="
                                    event.gallery_available &&
                                    c.is_approved &&
                                    c.file_url
                                "
                                :href="c.file_url"
                                :aria-label="`Buka ${c.type === 'voice' ? 'rekaman suara' : c.type === 'video' ? 'video' : 'foto'} dari ${c.guest_name || 'tamu'}`"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="grid size-13 shrink-0 place-items-center overflow-hidden rounded-lg border border-border bg-muted"
                            >
                                <Mic v-if="c.type === 'voice'" class="size-5" />
                                <Film
                                    v-else-if="
                                        c.type === 'video' && !c.thumbnail_url
                                    "
                                    class="size-5"
                                />
                                <img
                                    v-else
                                    :src="c.thumbnail_url ?? c.file_url"
                                    :alt="`Kiriman dari ${c.guest_name || 'Tamu'}`"
                                    width="52"
                                    height="52"
                                    class="size-13 object-cover"
                                    loading="lazy"
                                />
                            </a>
                            <div
                                v-else
                                class="grid size-13 shrink-0 place-items-center rounded-lg border border-border bg-muted text-muted-foreground"
                            >
                                <Images class="size-5" />
                            </div>

                            <!-- Meta & Message -->
                            <div class="min-w-0">
                                <div
                                    class="flex flex-wrap items-center justify-between gap-1.5"
                                >
                                    <p
                                        class="notranslate text-sm font-semibold text-foreground"
                                        translate="no"
                                    >
                                        {{ c.guest_name || 'Tamu Tanpa Nama' }}
                                    </p>
                                    <span
                                        class="shrink-0 text-[11px] text-muted-foreground"
                                    >
                                        {{ formatRelativeTime(c.created_at) }}
                                    </span>
                                </div>
                                <p
                                    v-if="c.message"
                                    class="mt-1 text-sm whitespace-pre-line text-muted-foreground"
                                >
                                    {{ c.message }}
                                </p>
                            </div>
                            <!-- Moderation Actions -->
                            <div
                                class="col-span-2 flex flex-wrap items-center justify-between gap-2 border-t border-border/60 pt-2"
                            >
                                <div
                                    class="flex flex-wrap items-center gap-1.5"
                                >
                                    <Badge
                                        :variant="
                                            c.is_approved
                                                ? 'default'
                                                : 'secondary'
                                        "
                                        class="px-2 py-0 text-[10px] font-normal"
                                    >
                                        {{
                                            c.is_approved
                                                ? c.visibility === 'private'
                                                    ? 'Disetujui'
                                                    : 'Tampil di Galeri'
                                                : 'Disembunyikan'
                                        }}
                                    </Badge>
                                    <Badge
                                        variant="outline"
                                        class="px-1.5 py-0 text-[10px] font-normal"
                                        :class="
                                            c.visibility === 'private'
                                                ? 'border-amber-300 bg-amber-50 text-amber-800'
                                                : 'border-slate-200 bg-slate-50 text-slate-600'
                                        "
                                    >
                                        <component
                                            :is="
                                                c.visibility === 'private'
                                                    ? Lock
                                                    : Globe
                                            "
                                            class="mr-1 size-2.5"
                                        />
                                        {{
                                            c.visibility === 'private'
                                                ? 'Privat'
                                                : 'Publik'
                                        }}
                                    </Badge>
                                </div>

                                <div class="flex items-center gap-1.5">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        class="h-11 px-2 text-xs"
                                        @click="toggleContribution(c.id)"
                                    >
                                        <component
                                            :is="c.is_approved ? EyeOff : Eye"
                                            class="mr-1 size-3"
                                        />
                                        {{
                                            c.is_approved
                                                ? 'Sembunyikan'
                                                : c.visibility === 'private'
                                                  ? 'Setujui'
                                                  : 'Tampilkan'
                                        }}
                                    </Button>

                                    <ConfirmDeleteDialog
                                        title="Hapus Momen Tamu?"
                                        description="Kiriman ini akan dihapus permanen dari galeri acaramu."
                                        @confirm="destroyContribution(c.id)"
                                    >
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            :aria-label="`Hapus kiriman dari ${c.guest_name || 'tamu'}`"
                                            class="size-11 shrink-0 px-2 text-destructive hover:text-destructive"
                                        >
                                            <Trash2 class="size-3.5" />
                                        </Button>
                                    </ConfirmDeleteDialog>
                                </div>
                            </div>
                        </article>
                    </div>

                    <DashboardPagination
                        class="mt-4"
                        :pagination="contributions"
                        label="kiriman"
                        @change="filterContributions(filter, $event)"
                    />
                </div>
            </aside>
        </div>
    </div>
</template>
