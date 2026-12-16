<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { dashboard, home, login } from '@/routes';

const { status = 404 } = defineProps<{ status?: number }>();

type ErrorContent = {
    title: string;
    description: string;
    action: 'login' | 'back' | 'retry' | 'archive';
};

const messages: Record<number, ErrorContent> = {
    401: {
        title: 'Masuk untuk melanjutkan',
        description:
            'Gunakan akun yang terhubung dengan acara ini untuk membuka halaman tersebut.',
        action: 'login',
    },
    403: {
        title: 'Akses terbatas',
        description:
            'Akun ini tidak punya akses ke halaman tersebut. Hubungi penyelenggara untuk memastikan tautannya benar.',
        action: 'login',
    },
    404: {
        title: 'Halaman tidak ditemukan',
        description:
            'Periksa kembali tautannya. Kalau kamu membuka album dari undangan, minta tautan terbaru kepada penyelenggara.',
        action: 'back',
    },
    409: {
        title: 'Arsip belum tersedia',
        description:
            'Buka halaman acara dan pilih “Siapkan ZIP” lagi setelah semua kiriman siap.',
        action: 'archive',
    },
    419: {
        title: 'Sesi sudah berakhir',
        description: 'Muat ulang halaman untuk melanjutkan.',
        action: 'retry',
    },
    429: {
        title: 'Tunggu sebentar',
        description:
            'Ada beberapa permintaan dalam waktu singkat. Coba lagi setelah beberapa saat.',
        action: 'retry',
    },
    500: {
        title: 'Halaman belum bisa dibuka',
        description:
            'Kami sedang mengalami gangguan. Coba muat ulang halaman beberapa saat lagi.',
        action: 'retry',
    },
    503: {
        title: 'Layanan sedang diperbarui',
        description: 'Silakan kembali beberapa saat lagi.',
        action: 'retry',
    },
};

const error = computed(() => messages[status] ?? messages[500]);

function reload() {
    window.location.reload();
}

function goBack() {
    window.history.back();
}

const canGoBack = typeof window !== 'undefined' && window.history.length > 1;
</script>

<template>
    <Head :title="error.title" />
    <PublicLayout>
        <main
            class="mx-auto grid w-[90%] max-w-2xl flex-1 place-content-center justify-items-center py-12 text-center sm:py-16"
        >
            <img
                src="/images/album-error.svg"
                alt=""
                width="186"
                height="142"
                class="mb-7 w-32 sm:w-40"
            />
            <h1
                class="font-display text-[clamp(2.15rem,5vw,3.4rem)] leading-[1.13] font-semibold tracking-tight text-balance"
            >
                {{ error.title }}
            </h1>
            <p class="mt-5 max-w-md leading-relaxed text-pretty text-pencil">
                {{ error.description }}
            </p>
            <div
                class="mt-7 flex w-full flex-col items-center justify-center gap-x-6 gap-y-1 text-sm font-semibold sm:flex-row"
            >
                <Link
                    v-if="error.action === 'login'"
                    :href="login()"
                    class="primary"
                    >{{ status === 401 ? 'Masuk' : 'Pilih akun lain' }}</Link
                >
                <button
                    v-if="error.action === 'retry'"
                    type="button"
                    class="primary"
                    @click="reload"
                >
                    Coba lagi
                </button>
                <Link
                    v-if="error.action === 'archive'"
                    :href="dashboard()"
                    class="primary"
                    >Kembali ke dashboard</Link
                >
                <Link
                    :href="home()"
                    :class="error.action === 'back' ? 'primary' : 'secondary'"
                    >Ke beranda</Link
                >
                <button
                    v-if="error.action === 'back' && canGoBack"
                    type="button"
                    class="secondary"
                    @click="goBack"
                >
                    Kembali
                </button>
            </div>
        </main>
    </PublicLayout>
</template>

<style scoped>
.primary,
.secondary {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 3rem;
}
.primary {
    padding: 0.75rem 1.6rem;
    background: var(--color-stamp);
    color: white;
    border-radius: 99px;
}
.primary:hover {
    background: #991f18;
}
.secondary {
    text-decoration: underline;
    text-underline-offset: 0.3rem;
}
</style>
