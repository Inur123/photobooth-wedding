<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import PhotostripPreview from '@/components/PhotostripPreview.vue';
import SectionButton from '@/components/SectionButton.vue';
import WeddingPrints from '@/components/WeddingPrints.vue';
import { Toaster } from '@/components/ui/sonner';
import { getEcho } from '@/lib/echo';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { dashboard, login, register } from '@/routes';

type PackageItem = {
    id: string;
    name: string;
    tagline: string | null;
    price: number;
    max_frames: number;
    gallery_days: number;
    allow_zip_download: boolean;
    allow_custom_theme: boolean;
    allow_video: boolean;
    max_video_seconds: number | null;
};

const props = defineProps<{
    canRegister: boolean;
    packages: PackageItem[];
    faqs: { question: string; answer: string }[];
}>();

const page = usePage();
const packages = ref(props.packages);
const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

const account = computed(() => {
    if (page.props.auth.user) return { href: dashboard(), label: 'Dashboard' };
    return props.canRegister
        ? { href: register(), label: 'Buat akun' }
        : { href: login(), label: 'Masuk ke akun' };
});

watch(
    () => props.packages,
    (items) => {
        packages.value = items;
    },
);

onMounted(() => {
    getEcho()
        ?.channel('packages')
        .listen('.PackageUpdated', (data: { packages: PackageItem[] }) => {
            if (Array.isArray(data.packages)) packages.value = data.packages;
        });
});

onUnmounted(() => getEcho()?.leaveChannel('packages'));
</script>

<template>
    <Head
        title="titip.moment — Photobooth Digital Pernikahan & Event | Scan QR dari HP Tamu"
    />
    <PublicLayout :can-register="canRegister">
        <Toaster position="bottom-right" close-button />
        <main class="landing">
            <section class="wrap introduction">
                <div class="pitch">
                    <h1>
                        Photobooth di<br />
                        <em>HP setiap tamu.</em>
                    </h1>
                    <p
                        class="mx-auto mt-6 max-w-[29rem] text-base leading-[1.75] text-pencil md:mx-0 lg:mt-8 lg:text-lg"
                    >
                        Tamu tinggal pindai kode QR untuk berfoto, merekam
                        video, atau menitipkan ucapan. Semua terkumpul di satu
                        album acaramu.
                    </p>
                    <div
                        class="mt-7 flex flex-wrap items-center justify-center gap-x-6 gap-y-3 md:justify-start lg:mt-9 lg:gap-8"
                    >
                        <SectionButton
                            section="paket"
                            class="action inline-flex"
                            >Lihat paket</SectionButton
                        >
                        <SectionButton
                            section="gaya-foto"
                            class="sample-link inline-flex items-center gap-2 font-semibold"
                        >
                            <svg
                                width="23"
                                height="23"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.65"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <path
                                    d="M3 6.8H6.8L8.6 4H15.4L17.2 6.8H21Q22 6.8 22 8V18Q22 20 20 20H4Q2 20 2 18V8Q2 6.8 3 6.8Z"
                                />
                                <circle cx="12" cy="13" r="4" />
                                <path d="M18 10h2" />
                            </svg>
                            Coba bingkai
                        </SectionButton>
                    </div>
                </div>
                <WeddingPrints priority class="hero-prints" />
            </section>

            <section
                id="cara-kerja"
                tabindex="-1"
                class="border-y border-print/15 bg-[#f4eee3]"
            >
                <div class="wrap walkthrough">
                    <h2 class="sr-only">Cara kerja photobooth digital</h2>
                    <article id="perbandingan">
                        <svg viewBox="0 0 78 76" aria-hidden="true">
                            <path
                                d="M10 61L20 11L59 8L54 62L10 66ZM59 9L71 58L55 62M21 54L46 52"
                            />
                            <g class="red">
                                <path
                                    d="M26 22L35 21L34 30L25 31ZM41 20L50 19L49 28L40 29ZM24 37L33 36L32 45L23 46ZM39 35L44 34L43 39L48 38M38 44L41 44M48 43L48 46"
                                />
                            </g>
                        </svg>
                        <div>
                            <h3>Bagikan kode QR</h3>
                            <p>
                                Cetak kode untuk meja tamu atau sertakan tautan
                                acara di undangan.
                            </p>
                        </div>
                    </article>
                    <article id="fitur">
                        <svg viewBox="0 0 78 76" aria-hidden="true">
                            <path
                                d="M18 14Q18 10 22 9L49 5Q53 5 54 9L62 61Q62 65 58 66L31 70Q26 71 26 66ZM31 13L42 11M40 63L48 62"
                            />
                            <path
                                class="red"
                                d="M39 49C34 45 25 39 27 33Q30 26 38 34C46 19 58 31 39 49ZM63 18L70 11M66 26L75 24M11 34L4 30"
                            />
                        </svg>
                        <div>
                            <h3>Tamu bebas berfoto</h3>
                            <p>
                                Setelah memindai kode, tamu bisa langsung
                                berpose di HP tanpa instal aplikasi.
                            </p>
                        </div>
                    </article>
                    <article>
                        <svg viewBox="0 0 78 76" aria-hidden="true">
                            <path
                                d="M10 20L22 17L26 10L41 7L45 13L64 9L71 57L17 66ZM16 27L65 19M19 29L25 64"
                            />
                            <g class="red">
                                <path
                                    d="M32 34L56 30L59 49L35 53ZM35 47L41 40L47 44L51 39L58 44"
                                />
                                <circle cx="50" cy="35" r="1.3" />
                            </g>
                        </svg>
                        <div>
                            <h3>Buka album acaramu</h3>
                            <p>
                                Lihat foto, video, pesan suara, dan ucapan. Kamu
                                yang mengatur siapa yang bisa melihatnya.
                            </p>
                        </div>
                    </article>
                </div>
            </section>

            <section id="gaya-foto" tabindex="-1" class="wrap spread">
                <PhotostripPreview />
            </section>

            <section
                id="paket"
                tabindex="-1"
                class="border-y border-print/15 bg-[#f5efe5]"
            >
                <div class="wrap spread">
                    <h2>Paket per acara</h2>
                    <p
                        v-if="packages.length"
                        class="mt-4 max-w-3xl leading-relaxed text-pencil"
                    >
                        Setiap paket sudah termasuk kode QR, album, foto
                        berbingkai, pesan suara, dan ucapan tertulis.
                    </p>
                    <div v-if="packages.length" class="plans">
                        <article v-for="pkg in packages" :key="pkg.id">
                            <h3 class="text-xl font-bold">{{ pkg.name }}</h3>
                            <p class="mt-2 font-display text-4xl font-semibold">
                                {{ rupiah.format(pkg.price) }}
                            </p>
                            <p
                                v-if="pkg.tagline"
                                class="mt-4 leading-relaxed text-pencil"
                            >
                                {{ pkg.tagline }}
                            </p>
                            <ul class="my-6 grid gap-3 text-sm font-medium">
                                <li>Album aktif {{ pkg.gallery_days }} hari</li>
                                <li>
                                    {{
                                        pkg.max_frames === 1
                                            ? '1 pose'
                                            : '1–' + pkg.max_frames + ' pose'
                                    }}
                                    per bingkai
                                </li>
                                <li v-if="pkg.allow_video">
                                    Video{{
                                        pkg.max_video_seconds
                                            ? ' hingga ' +
                                              pkg.max_video_seconds +
                                              ' detik'
                                            : ''
                                    }}
                                </li>
                                <li v-if="pkg.allow_custom_theme">
                                    Warna halaman dan bingkai pilihanmu
                                </li>
                                <li v-if="pkg.allow_zip_download">
                                    Unduh semua kiriman sekaligus
                                </li>
                            </ul>
                            <a
                                class="order"
                                :href="
                                    'mailto:kontak@titipmoment.id?subject=' +
                                    encodeURIComponent(
                                        'Tanya paket ' + pkg.name,
                                    )
                                "
                                >Tanya paket {{ pkg.name }}</a
                            >
                        </article>
                    </div>
                    <p v-else class="mt-4">
                        Paket belum tersedia.
                        <a href="mailto:kontak@titipmoment.id" class="underline"
                            >Hubungi kami</a
                        >
                        untuk menanyakan jadwal dan harga.
                    </p>
                    <div
                        class="mt-9 flex flex-wrap items-center gap-x-6 gap-y-3"
                    >
                        <Link :href="account.href" class="action inline-flex">{{
                            account.label
                        }}</Link>
                        <p class="max-w-md text-sm leading-relaxed text-pencil">
                            Hubungi tim titip.moment untuk memesan paket.
                            Setelah acara disiapkan, kamu bisa mengelolanya dari
                            dasbor.
                        </p>
                    </div>
                </div>
            </section>
            <section
                id="faq"
                tabindex="-1"
                class="wrap spread grid items-start gap-8 md:grid-cols-[1fr_1.6fr]"
            >
                <div>
                    <h2>Tanya jawab</h2>
                    <a
                        href="mailto:kontak@titipmoment.id"
                        class="mt-3 inline-flex min-h-11 items-center font-semibold text-stamp underline underline-offset-4"
                        >kontak@titipmoment.id</a
                    >
                </div>
                <div class="divide-y divide-print/20 border-y border-print/20">
                    <details
                        v-for="item in faqs"
                        :key="item.question"
                        name="questions"
                    >
                        <summary
                            class="flex min-h-16 list-none items-center justify-between gap-5 py-5 font-semibold"
                        >
                            {{ item.question }}
                        </summary>
                        <p class="pb-6 leading-relaxed text-pencil">
                            {{ item.answer }}
                        </p>
                    </details>
                </div>
            </section>
        </main>
    </PublicLayout>
</template>

<style scoped>
.wrap {
    width: min(90%, 76rem);
    margin-inline: auto;
}
.landing :deep(h2:not(.sr-only)),
h1 {
    font-family: var(--font-display);
    font-weight: 600;
    line-height: 1.1;
    letter-spacing: -0.045em;
}
.landing :deep(h2:not(.sr-only)) {
    font-size: clamp(2.15rem, 4vw, 3.45rem);
}
.landing :deep(:focus-visible) {
    outline: 3px solid var(--color-stamp);
    outline-offset: 4px;
}
.sample-link:hover,
summary:hover {
    color: var(--color-stamp);
}
.action {
    justify-content: center;
    align-items: center;
    padding: 0.9rem 1.65rem;
    min-height: 3.25rem;
    border-radius: 99px;
    background: var(--color-stamp);
    color: white;
    font-size: 0.95rem;
    font-weight: 700;
    transition: background-color 0.15s;
}
.action:hover {
    background: #981f18;
}
.introduction {
    display: grid;
    align-items: center;
    gap: 2.35rem;
    padding-block: clamp(2.5rem, 5.55vw, 5rem);
    text-align: center;
}
h1 {
    font-size: clamp(2.5rem, 11.65vw, 4.8rem);
}
h1 em {
    color: var(--color-stamp);
    font-weight: 500;
}
.sample-link {
    min-height: 3rem;
    font-size: 0.95rem;
}
.hero-prints {
    max-width: min(96%, 29rem);
    justify-self: center;
}
.walkthrough {
    display: grid;
    gap: 1.8rem;
    padding-block: clamp(2.3rem, 4.3vw, 4rem);
}
.walkthrough article {
    display: flex;
    gap: 1rem;
}
.walkthrough svg {
    flex: none;
    width: clamp(3.3rem, 5.25vw, 4.65rem);
    height: fit-content;
    fill: none;
    stroke: var(--color-print);
    stroke-width: 2.35;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.walkthrough .red {
    stroke: var(--color-stamp);
}
.walkthrough h3 {
    font-size: 1.08rem;
    font-weight: 700;
}
.walkthrough p {
    margin-top: 0.4rem;
    font-size: 0.92rem;
    line-height: 1.7;
    color: var(--color-pencil);
}
.spread {
    padding-block: clamp(3rem, 5.6vw, 5.5rem);
}
.plans {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 18rem), 1fr));
    gap: 2rem;
    margin-top: 2.5rem;
}
.plans article {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    padding-top: 1.65rem;
    border-top: 1px solid var(--color-print);
    overflow-wrap: anywhere;
}
.plans li {
    display: flex;
    gap: 0.7rem;
}
.plans li::before {
    content: '✓';
    color: var(--color-stamp);
    font-weight: 700;
}
.order {
    display: inline-flex;
    align-items: center;
    margin-top: auto;
    border: 1px solid;
    border-radius: 99px;
    min-height: 2.875rem;
    padding: 0.65rem 1.25rem;
    font-size: 0.875rem;
    font-weight: 600;
}
.order:hover {
    background: var(--color-print);
    color: white;
}
summary::-webkit-details-marker {
    display: none;
}
summary::after {
    content: '+';
    color: var(--color-stamp);
    font-size: 1.6rem;
    line-height: 1;
}
details[open] summary::after {
    content: '−';
}
@media (min-width: 40rem) {
    .walkthrough {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 4%;
    }
    .walkthrough article {
        display: block;
    }
    .walkthrough svg {
        margin-bottom: 0.8rem;
    }
}
@media (min-width: 48rem) {
    .introduction {
        grid-template-columns: 49% 47%;
        gap: 4%;
        text-align: left;
    }
    .hero-prints {
        max-width: none;
    }
    h1 {
        font-size: min(5.95vw, 5.1rem);
    }
}
@media (min-width: 68rem) {
    .walkthrough article {
        display: flex;
    }
}
@media (max-width: 25rem) {
    .action {
        padding-inline: 1.1rem;
    }
    .sample-link {
        font-size: 0.875rem;
    }
}
</style>
