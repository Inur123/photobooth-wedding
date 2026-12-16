<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { watch } from 'vue';
import { Toaster } from '@/components/ui/sonner';
import { notifyAuthError } from '@/lib/flashToast';
import AuthSimpleLayout from '@/layouts/auth/AuthSimpleLayout.vue';
import WeddingPrints from '@/components/WeddingPrints.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';

withDefaults(
    defineProps<{
        title?: string;
        description?: string;
        currentTab?: 'login' | 'register' | 'forgot' | 'verify' | 'reset';
    }>(),
    {
        title: '',
        description: '',
        currentTab: 'login',
    },
);

const page = usePage();

watch(
    () => page.props.errors,
    (errors) => {
        if (
            page.props.auth.user ||
            !errors ||
            Object.keys(errors).length === 0
        ) {
            return;
        }

        const messages = Array.from(new Set(Object.values(errors)));
        for (const msg of messages) {
            if (typeof msg === 'string' && msg.trim()) {
                notifyAuthError(msg);
            }
        }
    },
    { deep: true, immediate: true },
);
</script>

<template>
    <AuthSimpleLayout
        v-if="page.props.auth.user"
        :title="title"
        :description="description"
        :current-tab="currentTab"
    >
        <slot />
    </AuthSimpleLayout>
    <PublicLayout
        v-else
        auth-page
        :recovery="currentTab === 'forgot' || currentTab === 'reset'"
    >
        <Toaster position="bottom-right" close-button />
        <main
            class="mx-auto grid w-[90%] max-w-5xl flex-1 items-center gap-8 py-9 sm:py-12 lg:grid-cols-2 lg:gap-24"
        >
            <WeddingPrints class="hidden lg:block" />
            <div class="mx-auto w-full max-w-md min-w-0">
                <h1
                    class="font-display text-3xl font-semibold tracking-tight text-balance sm:text-4xl"
                >
                    {{ title }}
                </h1>
                <p
                    v-if="description"
                    class="mt-3 text-sm leading-relaxed text-pencil"
                >
                    {{ description }}
                </p>
                <div class="mt-7"><slot /></div>
            </div>
        </main>
    </PublicLayout>
</template>

<style scoped>
main :deep(input:not([type='checkbox'])) {
    min-height: 2.875rem;
    font-size: 1rem;
    background-color: white;
}
main :deep([role='alert']) {
    overflow-wrap: anywhere;
}
</style>
