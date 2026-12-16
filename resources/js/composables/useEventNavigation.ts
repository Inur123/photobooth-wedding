import { router } from '@inertiajs/vue3';
import { computed, nextTick, useTemplateRef } from 'vue';
import { section as guestSection, show } from '@/routes/event';
import { album as ownerAlbum } from '@/routes/event/owner';
import type {
    GuestAlbumTab,
    GuestExperienceProps,
    GuestSection,
} from '@/types/event';

const tabPaths: Record<GuestAlbumTab, GuestSection> = {
    album: 'album',
    reels: 'reels',
    notes: 'catatan',
    info: 'acara',
};

export function useEventNavigation(props: Readonly<GuestExperienceProps>) {
    const titleRef = useTemplateRef<HTMLElement>('titleRef');
    const activeTab = computed(() => props.navigation.tab);
    const albumView = computed(() => props.navigation.view);
    const noteFilter = computed(() => props.navigation.filter);
    const composing = computed(() => props.navigation.section === 'titip');
    const entered = computed(() => props.navigation.section !== 'cover');

    function sectionUrl(
        section: GuestSection,
        view = albumView.value,
        filter = noteFilter.value,
    ) {
        const event = props.event.slug;
        if (section === 'cover') return show.url(event);
        const destination =
            section === 'titip' ? tabPaths[activeTab.value] : section;
        const query: Record<string, string> = {};
        if (section === 'titip') query.from = destination;
        if (destination === 'album' && view === 'grid') query.view = view;
        if (destination === 'catatan' && filter !== 'all')
            query.filter = filter;

        const args = { event, section };
        return props.ownerView
            ? ownerAlbum.url(args, { query })
            : guestSection.url(args, { query });
    }

    function navigate(url: string, replace = false, preserveScroll = false) {
        // A reset-only Inertia visit omits navigation and the new tab's total.
        router.get(url, {}, { preserveState: true, preserveScroll, replace });
    }

    function setAlbumView(view: 'feed' | 'grid') {
        router.replace({
            url: sectionUrl('album', view),
            preserveScroll: true,
            preserveState: true,
            props: (current) => ({
                ...current,
                navigation: { ...props.navigation, view },
            }),
        });
    }

    function setNoteFilter(filter: 'all' | 'wish' | 'voice') {
        navigate(sectionUrl('catatan', albumView.value, filter), true, true);
    }

    function openAlbum() {
        router.get(
            sectionUrl('album'),
            {},
            {
                preserveState: true,
                onSuccess: async () => {
                    await nextTick();
                    titleRef.value?.focus({ preventScroll: true });
                },
            },
        );
    }

    function openComposer() {
        navigate(sectionUrl('titip'), false, true);
    }

    function closeComposer() {
        navigate(sectionUrl(tabPaths[activeTab.value]), true, true);
    }

    return {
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
    };
}
