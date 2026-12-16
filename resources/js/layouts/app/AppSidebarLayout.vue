<script setup lang="ts">
import { useMediaQuery } from '@vueuse/core';
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import MobileBottomNav from '@/components/MobileBottomNav.vue';
import { Toaster } from '@/components/ui/sonner';
import { SIDEBAR_MOBILE_BREAKPOINT } from '@/components/ui/sidebar/utils';
import type { BreadcrumbItem } from '@/types';

const mobile = useMediaQuery(`(width < ${SIDEBAR_MOBILE_BREAKPOINT}px)`);

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar />
        <AppContent
            variant="sidebar"
            class="dashboard-content min-w-0 overflow-x-clip pb-[calc(6rem+env(safe-area-inset-bottom))] md:pb-6"
        >
            <AppSidebarHeader :breadcrumbs="breadcrumbs" />
            <slot />
        </AppContent>
        <MobileBottomNav />
        <Toaster
            :position="mobile ? 'top-center' : 'bottom-right'"
            :mobile-offset="{ top: 'calc(4.25rem + env(safe-area-inset-top))' }"
            :offset="mobile ? { top: '4.25rem' } : '1.5rem'"
            :duration="3000"
            close-button
        />
    </AppShell>
</template>
