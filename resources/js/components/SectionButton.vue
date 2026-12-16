<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { home } from '@/routes';

const { section, homeSection = false } = defineProps<{
    section: string;
    homeSection?: boolean;
}>();

const page = usePage();
const needsHome = computed(() => homeSection && page.component !== 'Welcome');

function scrollToSection() {
    const target = document.getElementById(section);
    target?.focus({ preventScroll: true });
    target?.scrollIntoView();
}

function navigate() {
    if (needsHome.value) {
        router.visit(home(), { onSuccess: scrollToSection });
    } else {
        scrollToSection();
    }
}
</script>

<template>
    <button
        type="button"
        :aria-controls="needsHome ? undefined : section"
        @click="navigate"
    >
        <slot />
    </button>
</template>
