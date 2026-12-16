<script setup lang="ts">
import { formatCount } from '@/lib/utils';
import { Head, Link, router, InfiniteScroll } from '@inertiajs/vue3';
import {
    AudioLines,
    BookOpen,
    CalendarDays,
    Camera,
    Film,
    Grid3X3,
    Heart,
    Info,
    LayoutList,
    LockKeyhole,
    MapPin,
    MessageSquare,
    Share2,
    X,
} from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import ContributionCard from '@/components/event/ContributionCard.vue';
import ContributionSkeleton from '@/components/event/ContributionSkeleton.vue';
import ContributionComposer from '@/components/event/ContributionComposer.vue';
import EventCover from '@/components/event/EventCover.vue';
import GalleryImage from '@/components/event/GalleryImage.vue';
import { useEventNavigation } from '@/composables/useEventNavigation';
import { useEventUpdates } from '@/composables/useEventUpdates';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Toaster } from '@/components/ui/sonner';
import { eventDate, eventName, eventTheme, initials } from '@/lib/eventTheme';
import type { GuestContribution, GuestExperienceProps } from '@/types/event';
import '../../../css/event-experience.css';

const props = defineProps<GuestExperienceProps>();
const hasVideo = computed(() =>
    props.event.capabilities.types.includes('video'),
);
const {
    activeTab,
    albumView,
    noteFilter,
    composing,
    entered,
    tabPaths,
    sectionUrl,
    setAlbumView,
    setNoteFilter,
    openAlbum,
    openComposer,
    closeComposer,
} = useEventNavigation(props);
watch(
    () => props.isOpen,
    (val) => {
        if (!val) toast.info('Acara sudah ditutup untuk kiriman baru.');
    },
);
const selectedPhoto = ref<GuestContribution | null>(null);
const refreshing = ref(false);
const refreshError = ref(false);
const styles = computed(() => eventTheme(props.event));
const title = computed(() => eventName(props.event));

const contributionsList = computed(() => {
    const data = props.contributions;
    return Array.isArray(data) ? data : data.data;
});

const photos = computed(() =>
    contributionsList.value.filter((item) => item.type === 'photo'),
);
const reels = computed(() =>
    contributionsList.value.filter((item) => item.type === 'video'),
);
const notes = computed(() =>
    contributionsList.value.filter((item) =>
        ['wish', 'voice'].includes(item.type),
    ),
);
const filtered = computed(() =>
    activeTab.value === 'album'
        ? photos.value
        : activeTab.value === 'reels'
          ? reels.value
          : notes.value.filter(
                (item) =>
                    noteFilter.value === 'all' ||
                    item.type === noteFilter.value,
            ),
);
const sectionTitle = computed(
    () =>
        ({
            album: 'Momen bersama.',
            reels: 'Cerita yang bergerak.',
            notes: 'Dari hati, untuk nanti.',
            info: 'Tentang hari ini.',
        })[activeTab.value],
);
const emptyText = computed(() =>
    !props.isOpen
        ? 'Belum ada kiriman yang ditampilkan untuk acara ini.'
        : {
              album: 'Album ini menunggu sudut pandangmu.',
              reels: props.event.capabilities.types.includes('video')
                  ? 'Belum ada video di sini. Titipkan cerita pertamamu.'
                  : 'Paket acara ini difokuskan pada album foto, voice note, dan ucapan.',
              notes: 'Ruang untuk doa dan suara orang-orang tersayang.',
              info: '',
          }[activeTab.value],
);
const nav = computed(() => [
    { id: 'album' as const, label: 'Album', icon: BookOpen },
    ...(hasVideo.value
        ? [{ id: 'reels' as const, label: 'Reels', icon: Film }]
        : []),
    { id: 'notes' as const, label: 'Catatan', icon: MessageSquare },
    { id: 'info' as const, label: 'Acara', icon: Info },
]);
let pendingRefresh = false;
let disposed = false;
onBeforeUnmount(() => {
    disposed = true;
});
const canRefresh = () => !disposed && entered.value && !composing.value;
useEventUpdates(props.event.slug, canRefresh, refresh);

function refresh(force = false) {
    if (!canRefresh()) return;
    if (refreshing.value) {
        pendingRefresh = true;
        return;
    }
    pendingRefresh = false;
    const entries = contributionsList.value;
    const compare = !force && entries.length > 150;
    const tab = activeTab.value;
    const filter = noteFilter.value;
    let changed = false;
    refreshing.value = true;
    router.reload({
        reset: compare ? [] : ['contributions'],
        headers: {
            'X-Gallery-Window': String(entries.length),
            ...(tab === 'album' && albumView.value === 'grid'
                ? {
                      'X-Gallery-Known': entries
                          .slice(0, 15)
                          .map((entry) => entry.id)
                          .join(','),
                  }
                : {}),
        },
        only: [
            'event',
            'totalContributions',
            compare ? 'galleryIds' : 'contributions',
            'isOpen',
            'canViewGallery',
            'canViewPrivate',
        ],
        onSuccess: () => {
            if (tab !== activeTab.value || filter !== noteFilter.value) return;
            refreshError.value = false;
            if (compare) {
                const ids = props.galleryIds ?? [];
                changed =
                    ids.length !== entries.length ||
                    ids.some((id, i) => id !== entries[i].id);
                if (changed) selectedPhoto.value = null;
                return;
            }
            if (
                selectedPhoto.value &&
                !contributionsList.value.some(
                    (item) => item.id === selectedPhoto.value?.id,
                )
            )
                selectedPhoto.value = null;
        },
        onError: () => {
            refreshError.value = true;
        },
        onFinish: () => {
            refreshing.value = false;
            if ((changed || pendingRefresh) && !document.hidden)
                refresh(changed);
        },
    });
}

async function share() {
    const url = `${window.location.origin}/e/${props.event.slug}`;
    try {
        if (navigator.share) {
            await navigator.share({
                title: title.value,
                url,
            });
        } else {
            await navigator.clipboard.writeText(url);
            toast.success('Tautan acara berhasil disalin.');
        }
    } catch (cause) {
        if (!(cause instanceof Error && cause.name === 'AbortError')) {
            toast.error(
                'Tautan belum bisa disalin. Salin alamat halaman dari browser.',
            );
        }
    }
}
</script>

<template>
    <Head
        :title="`${title} — Photobooth & Album Kenangan Digital | titip.moment`"
    />
    <Toaster position="top-center" close-button />
    <main
        class="guest-experience"
        :style="styles"
        :data-event-theme="event.theme"
    >
        <EventCover v-if="!entered" :event="event" @open="openAlbum" />
        <div v-else class="guest-album">
            <header class="album-masthead">
                <Link
                    :href="sectionUrl('cover')"
                    preserve-state
                    class="event-wordmark"
                    aria-label="Buka kembali sampul acara"
                >
                    titip<span>.</span>moment</Link
                ><span class="album-masthead-label">{{
                    canViewPrivate ? 'Album pemilik acara' : 'Album kenangan'
                }}</span
                ><button
                    type="button"
                    class="event-icon-button"
                    aria-label="Bagikan tautan acara"
                    @click="share"
                >
                    <Share2 aria-hidden="true" />
                </button>
            </header>
            <div class="album-layout">
                <aside class="album-sidebar">
                    <div class="album-emblem" aria-hidden="true">
                        <img
                            v-if="event.cover_url"
                            :src="event.cover_url"
                            alt=""
                        />
                        <template v-else
                            ><span class="notranslate" translate="no">{{
                                [event.party_one_name, event.party_two_name]
                                    .filter(Boolean)
                                    .map((name) => name![0])
                                    .join('')
                            }}</span></template
                        >
                    </div>
                    <h2 class="notranslate" translate="no">
                        {{ event.party_one_name
                        }}<template v-if="event.party_two_name"
                            ><span>&amp;</span
                            >{{ event.party_two_name }}</template
                        >
                    </h2>
                    <p class="album-date">{{ eventDate(event.event_date) }}</p>
                    <p v-if="event.venue" class="album-location">
                        <MapPin aria-hidden="true" />{{ event.venue }}
                    </p>
                    <p class="album-sidebar-note">
                        <template v-if="event.welcome_message">{{
                            event.welcome_message
                        }}</template>
                        <template v-else
                            >Hari ini lewat sekali.<br />Kenangannya tinggal di
                            sini.</template
                        >
                    </p>
                    <Link
                        :href="sectionUrl('cover')"
                        preserve-state
                        class="event-secondary"
                    >
                        <BookOpen aria-hidden="true" />Lihat sampul
                    </Link>
                </aside>
                <section class="album-content" aria-label="Galeri acara">
                    <div class="album-mobile-context">
                        <span class="guest-avatar" aria-hidden="true"
                            ><img
                                v-if="event.cover_url"
                                :src="event.cover_url"
                                alt=""
                            /><template v-else
                                ><span class="notranslate" translate="no">{{
                                    initials(event.party_one_name)
                                }}</span></template
                            ></span
                        >
                        <div>
                            <strong class="notranslate" translate="no">{{
                                title
                            }}</strong
                            ><span>{{ eventDate(event.event_date) }}</span>
                        </div>
                    </div>
                    <header class="album-section-heading">
                        <div>
                            <p class="album-section-label">
                                {{
                                    activeTab === 'album'
                                        ? 'Album foto'
                                        : activeTab === 'reels'
                                          ? 'Reels'
                                          : activeTab === 'notes'
                                            ? 'Catatan & voice note'
                                            : 'Acara kita'
                                }}
                            </p>
                            <h1 ref="titleRef" tabindex="-1">
                                {{ sectionTitle }}
                            </h1>
                        </div>
                    </header>
                    <p
                        v-if="!isOpen"
                        class="event-status-message"
                        role="status"
                    >
                        Pengiriman momen belum dibuka atau sudah berakhir.
                        Kenangan yang tersedia tetap bisa dilihat.
                    </p>
                    <template v-if="activeTab === 'info'">
                        <article class="event-info-panel">
                            <span class="info-monogram" aria-hidden="true"
                                ><img
                                    v-if="event.cover_url"
                                    :src="event.cover_url"
                                    alt=""
                                /><template v-else
                                    ><span class="notranslate" translate="no">{{
                                        initials(event.party_one_name)
                                    }}</span></template
                                ></span
                            >
                            <h2 class="notranslate" translate="no">
                                {{ title }}
                            </h2>
                            <dl>
                                <div>
                                    <dt>
                                        <CalendarDays
                                            aria-hidden="true"
                                        />Tanggal acara
                                    </dt>
                                    <dd>{{ eventDate(event.event_date) }}</dd>
                                </div>
                                <div v-if="event.venue">
                                    <dt><MapPin aria-hidden="true" />Tempat</dt>
                                    <dd>{{ event.venue }}</dd>
                                </div>
                                <div v-if="event.welcome_message">
                                    <dt>
                                        <Heart aria-hidden="true" />Pesan
                                        Sambutan
                                    </dt>
                                    <dd class="info-notes-text">
                                        {{ event.welcome_message }}
                                    </dd>
                                </div>
                                <div>
                                    <dt>
                                        <BookOpen aria-hidden="true" />Album
                                        tamu
                                    </dt>
                                    <dd>
                                        {{
                                            canViewGallery
                                                ? 'Momen bersama, dari semua tamu.'
                                                : 'Kiriman disimpan untuk pemilik acara.'
                                        }}
                                    </dd>
                                </div>
                            </dl>
                            <button
                                type="button"
                                class="event-secondary"
                                @click="share"
                            >
                                <Share2 aria-hidden="true" />Bagikan acara
                            </button>
                        </article>
                    </template>
                    <div
                        v-else-if="!event.gallery_available"
                        class="album-empty"
                    >
                        <h2>Masa aktif galeri sudah berakhir.</h2>
                        <p>
                            Hubungi pemilik acara untuk informasi lebih lanjut.
                        </p>
                    </div>
                    <div v-else-if="!canViewGallery" class="album-empty">
                        <LockKeyhole class="empty-icon" aria-hidden="true" />
                        <h2>Kenangan untuk pemilik acara.</h2>
                        <p>
                            Galeri ini bersifat privat. Kamu tetap bisa
                            menitipkan momen dan ucapanmu.
                        </p>
                        <button
                            v-if="isOpen"
                            type="button"
                            class="event-primary"
                            @click="openComposer"
                        >
                            <Camera aria-hidden="true" />Titipkan momen
                        </button>
                    </div>
                    <template v-else>
                        <div class="album-toolbar">
                            <p aria-live="polite">
                                {{
                                    activeTab === 'album'
                                        ? `${formatCount(totalContributions)} foto`
                                        : activeTab === 'reels'
                                          ? `${formatCount(totalContributions)} video`
                                          : `${formatCount(totalContributions)} catatan`
                                }}
                            </p>
                            <div
                                v-if="activeTab === 'album'"
                                class="view-toggle"
                                aria-label="Tampilan album"
                            >
                                <button
                                    type="button"
                                    class="event-icon-button"
                                    aria-label="Tampilan postingan"
                                    :aria-pressed="albumView === 'feed'"
                                    @click="setAlbumView('feed')"
                                >
                                    <LayoutList aria-hidden="true" /></button
                                ><button
                                    type="button"
                                    class="event-icon-button"
                                    aria-label="Tampilan grid foto"
                                    :aria-pressed="albumView === 'grid'"
                                    @click="setAlbumView('grid')"
                                >
                                    <Grid3X3 aria-hidden="true" />
                                </button>
                            </div>
                            <div
                                v-if="activeTab === 'notes'"
                                class="note-filters"
                                aria-label="Filter catatan"
                            >
                                <button
                                    v-for="filter in [
                                        'all',
                                        'wish',
                                        'voice',
                                    ] as const"
                                    :key="filter"
                                    type="button"
                                    :aria-pressed="noteFilter === filter"
                                    @click="setNoteFilter(filter)"
                                >
                                    {{
                                        {
                                            all: 'Semua',
                                            wish: 'Ucapan',
                                            voice: 'Suara',
                                        }[filter]
                                    }}
                                </button>
                            </div>
                        </div>
                        <div
                            v-if="refreshError"
                            class="guest-error"
                            role="status"
                        >
                            Kiriman belum berhasil diperbarui.
                            <button
                                type="button"
                                class="event-text-button"
                                @click="refresh()"
                            >
                                Coba lagi
                            </button>
                        </div>
                        <p
                            v-if="refreshing"
                            class="refresh-status"
                            role="status"
                        >
                            Memperbarui kiriman…
                        </p>
                        <div v-if="!filtered.length" class="album-empty">
                            <div class="empty-keepsake" aria-hidden="true">
                                <component
                                    :is="
                                        activeTab === 'album'
                                            ? Camera
                                            : activeTab === 'reels'
                                              ? Film
                                              : noteFilter === 'voice'
                                                ? AudioLines
                                                : MessageSquare
                                    "
                                />
                            </div>
                            <h2>
                                {{
                                    !isOpen
                                        ? 'Belum ada kenangan tersimpan.'
                                        : activeTab === 'album'
                                          ? 'Cerita pertama, darimu?'
                                          : activeTab === 'reels'
                                            ? 'Putar lagi momen indahnya.'
                                            : 'Sedikit kata, banyak makna.'
                                }}
                            </h2>
                            <p>{{ emptyText }}</p>
                            <button
                                v-if="isOpen"
                                type="button"
                                class="event-primary"
                                @click="openComposer"
                            >
                                <Camera aria-hidden="true" />Titipkan momen
                            </button>
                        </div>
                        <InfiniteScroll
                            v-else-if="
                                activeTab === 'album' && albumView === 'grid'
                            "
                            class="photo-grid"
                            data="contributions"
                            preserve-url
                            only-next
                        >
                            <button
                                v-for="photo in photos"
                                :key="photo.id"
                                type="button"
                                class="photo-grid-item"
                                :class="{
                                    'is-photobooth':
                                        photo.layout && photo.layout > 1,
                                }"
                                :aria-label="`Lihat foto dari ${photo.guest_name || 'seorang tamu'}`"
                                @click="selectedPhoto = photo"
                            >
                                <GalleryImage
                                    v-if="photo.file_url"
                                    :url="photo.file_url"
                                    :thumbnail="photo.thumbnail_url"
                                    :preview="photo.grid_preview"
                                    :alt="`Foto dari ${photo.guest_name || 'seorang tamu'}`"
                                    width="400"
                                    height="400"
                                /><span
                                    v-if="photo.layout && photo.layout > 1"
                                    class="photo-layout-tag"
                                    ><Grid3X3 aria-hidden="true" />{{
                                        photo.layout
                                    }}</span
                                >
                            </button>
                            <template #loading>
                                <p
                                    role="status"
                                    class="col-span-full py-3 text-center text-sm"
                                >
                                    Memuat foto berikutnya…
                                </p>
                            </template>
                        </InfiniteScroll>
                        <div
                            v-else
                            :key="`${activeTab}-${noteFilter}`"
                            class="contribution-list"
                            :class="{ 'reels-list': activeTab === 'reels' }"
                        >
                            <InfiniteScroll
                                class="contribution-items-flow"
                                :data="'contributions'"
                                :only-next="true"
                                preserve-url
                            >
                                <template #default>
                                    <ContributionCard
                                        v-for="contribution in filtered"
                                        :key="contribution.id"
                                        :contribution="contribution"
                                        :event-title="title"
                                    />
                                </template>
                                <template #loading>
                                    <ContributionSkeleton
                                        v-for="n in 3"
                                        :key="`sk-${n}`"
                                    />
                                </template>
                            </InfiniteScroll>
                        </div>
                    </template>
                    <p class="album-endnote">
                        Dititipkan hari ini. Dikenang berkali-kali.
                    </p>
                </section>
                <aside class="album-right-note">
                    <span class="right-note-number">Dari kamu,</span>
                    <p>
                        Yang sederhana<br />sering jadi yang<br /><em
                            >paling berharga.</em
                        >
                    </p>
                    <span>Foto spontan. Suara tawa.<br />Doa yang tulus.</span
                    ><button
                        v-if="isOpen"
                        class="event-text-button"
                        type="button"
                        @click="openComposer"
                    >
                        Titipkan ceritamu
                    </button>
                </aside>
            </div>
            <nav
                class="guest-bottom-nav"
                :class="{ 'guest-bottom-nav--four': !hasVideo }"
                aria-label="Navigasi acara"
            >
                <template v-for="(item, index) in nav" :key="item.id">
                    <button
                        v-if="hasVideo && index === 2"
                        type="button"
                        class="nav-camera"
                        :disabled="!isOpen"
                        :aria-label="
                            isOpen
                                ? 'Titipkan momen'
                                : 'Pengiriman momen ditutup'
                        "
                        @click="openComposer"
                    >
                        <span><Camera aria-hidden="true" /></span
                        ><small>Titip</small>
                    </button>
                    <Link
                        :href="sectionUrl(tabPaths[item.id])"
                        preserve-state
                        class="nav-destination"
                        :aria-current="
                            activeTab === item.id ? 'page' : undefined
                        "
                    >
                        <component :is="item.icon" aria-hidden="true" /><span>{{
                            item.label
                        }}</span>
                    </Link>
                </template>
                <button
                    v-if="!hasVideo"
                    type="button"
                    class="nav-camera"
                    :disabled="!isOpen"
                    :aria-label="
                        isOpen ? 'Titipkan momen' : 'Pengiriman momen ditutup'
                    "
                    @click="openComposer"
                >
                    <span><Camera aria-hidden="true" /></span
                    ><small>Titip</small>
                </button>
            </nav>
        </div>
        <ContributionComposer
            v-if="composing && isOpen"
            :event="event"
            @close="closeComposer"
            :owner-view="ownerView"
            :view="albumView"
        />
        <Dialog
            :open="!!selectedPhoto"
            @update:open="
                (open) => {
                    if (!open) selectedPhoto = null;
                }
            "
            ><DialogContent
                :style="styles"
                class="guest-dialog photo-detail-dialog"
                :show-close-button="false"
                @keydown.esc.stop.prevent="selectedPhoto = null"
                ><div class="photo-detail-heading">
                    <DialogTitle
                        >Foto dari
                        <span class="notranslate" translate="no">{{
                            selectedPhoto?.guest_name || 'seorang tamu'
                        }}</span></DialogTitle
                    ><DialogClose as-child
                        ><button
                            type="button"
                            class="event-icon-button"
                            aria-label="Tutup foto"
                        >
                            <X aria-hidden="true" /></button
                    ></DialogClose>
                </div>
                <DialogDescription class="sr-only"
                    >Foto yang dititipkan untuk
                    <span class="notranslate" translate="no">{{
                        title
                    }}</span></DialogDescription
                ><ContributionCard
                    v-if="selectedPhoto"
                    :contribution="selectedPhoto"
                    :event-title="title" /></DialogContent
        ></Dialog>
    </main>
</template>
