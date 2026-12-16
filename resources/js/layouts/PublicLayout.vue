<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { onClickOutside, useEventListener, useMediaQuery } from '@vueuse/core';
import { onMounted, ref, useTemplateRef, watch } from 'vue';
import SectionButton from '@/components/SectionButton.vue';
import { dashboard, home, login, privacy, register, terms } from '@/routes';

const {
    canRegister = true,
    authPage = false,
    recovery = false,
} = defineProps<{
    canRegister?: boolean;
    authPage?: boolean;
    recovery?: boolean;
}>();

const page = usePage();
const menuOpen = ref(false);
const header = useTemplateRef('header');
const menuButton = useTemplateRef('menuButton');
const wide = useMediaQuery('(min-width: 64rem)');
watch(wide, () => {
    menuOpen.value = false;
});
onClickOutside(header, () => {
    menuOpen.value = false;
});

function closeMenu() {
    if (menuOpen.value) {
        menuOpen.value = false;
        menuButton.value?.focus();
    }
}

const links = [
    { label: 'Cara kerja', section: 'cara-kerja' },
    { label: 'Contoh foto', section: 'gaya-foto' },
    { label: 'Paket & harga', section: 'paket' },
    { label: 'FAQ', section: 'faq' },
];

function openLegacySection() {
    const { hash, pathname, search } = window.location;
    if (!hash) return;

    const target = document.getElementById(hash.slice(1));
    if (!target?.matches('main section, main article')) return;

    router.replace({
        url: pathname + search,
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => target.scrollIntoView(),
    });
}

onMounted(openLegacySection);
useEventListener('hashchange', openLegacySection);
</script>

<template>
    <div
        class="flex min-h-dvh flex-col bg-paper text-print selection:bg-[#f9cdc3]"
    >
        <header
            ref="header"
            class="z-20 border-b border-print/15 bg-paper"
            :class="{ 'sticky top-0': !authPage }"
            @keydown.esc="closeMenu"
        >
            <div
                class="page-width flex h-17 items-center justify-between gap-3 lg:h-21"
            >
                <Link
                    :href="home()"
                    aria-label="Beranda titip.moment"
                    @click="menuOpen = false"
                >
                    <img
                        src="/images/titip-momen-logo-web.png"
                        alt="titip.moment"
                        width="900"
                        height="209"
                        class="w-29 sm:w-36 lg:w-39"
                    />
                </Link>
                <Link
                    v-if="authPage"
                    :href="recovery ? login() : home()"
                    class="text-sm font-semibold"
                >
                    {{ recovery ? 'Kembali ke login' : 'Ke beranda' }}
                </Link>
                <template v-else>
                    <nav
                        class="hidden items-center gap-9 text-sm font-semibold lg:flex"
                        aria-label="Utama"
                    >
                        <SectionButton
                            v-for="item in links"
                            :key="item.section"
                            :section="item.section"
                            home-section
                            >{{ item.label }}</SectionButton
                        >
                    </nav>
                    <div
                        class="flex items-center gap-4 text-sm font-semibold sm:gap-6"
                    >
                        <div class="hidden items-center gap-6 lg:flex">
                            <Link
                                v-if="page.props.auth?.user"
                                :href="dashboard()"
                                class="account"
                                >Dashboard</Link
                            >
                            <template v-else>
                                <Link :href="login()">Masuk</Link>
                                <Link
                                    v-if="canRegister"
                                    :href="register()"
                                    class="account"
                                    >Buat akun</Link
                                >
                            </template>
                        </div>
                        <button
                            ref="menuButton"
                            type="button"
                            aria-controls="mobile-nav"
                            :aria-expanded="menuOpen"
                            class="-mr-2.5 grid size-11 place-items-center lg:hidden"
                            :aria-label="menuOpen ? 'Tutup menu' : 'Buka menu'"
                            @click="menuOpen = !menuOpen"
                        >
                            <svg
                                width="23"
                                height="23"
                                viewBox="0 0 18 18"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.7"
                                aria-hidden="true"
                            >
                                <path
                                    :d="
                                        menuOpen
                                            ? 'M3 3L15 15M3 15L15 3'
                                            : 'M1 3H17M1 9H17M1 15H17'
                                    "
                                />
                            </svg>
                        </button>
                    </div>
                </template>
            </div>
            <nav
                v-if="!authPage"
                v-show="menuOpen"
                id="mobile-nav"
                aria-label="Menu ponsel"
                class="absolute inset-x-0 top-full grid overflow-y-auto overscroll-contain border-y border-print/15 bg-paper px-[5%] py-3 font-semibold shadow-md lg:hidden"
                @click="menuOpen = false"
            >
                <SectionButton
                    v-for="item in links"
                    :key="item.section"
                    :section="item.section"
                    home-section
                    >{{ item.label }}</SectionButton
                >
                <div
                    class="mt-2 grid gap-2.5 border-t border-print/15 pt-4 pb-1 text-sm"
                >
                    <Link
                        v-if="page.props.auth?.user"
                        :href="dashboard()"
                        class="account"
                        >Dashboard</Link
                    >
                    <template v-else>
                        <Link
                            :href="login()"
                            class="justify-center rounded-full border border-print/35"
                            >Masuk</Link
                        >
                        <Link
                            v-if="canRegister"
                            :href="register()"
                            class="account"
                            >Buat akun</Link
                        >
                    </template>
                </div>
            </nav>
        </header>

        <slot />

        <footer class="mt-auto border-t border-print/15 bg-paper">
            <div class="page-width footer-grid text-sm font-medium">
                <Link
                    v-if="!authPage"
                    :href="home()"
                    aria-label="Kembali ke beranda"
                    class="brand"
                >
                    <img
                        src="/images/titip-momen-logo-web.png"
                        alt="titip.moment"
                        width="900"
                        height="209"
                        class="w-[8.5rem]"
                    />
                </Link>
                <a class="contact gap-2" href="mailto:kontak@titipmoment.id">
                    <svg
                        aria-hidden="true"
                        width="18"
                        height="18"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-linejoin="round"
                        stroke-width="1.65"
                    >
                        <rect x="2" y="5" width="20" height="14" rx="2" />
                        <path d="M3 6L12 13L21 6" />
                    </svg>
                    kontak@titipmoment.id
                </a>
                <nav aria-label="Informasi layanan" class="policies">
                    <Link :href="terms()">Ketentuan layanan</Link>
                    <Link :href="privacy()">Kebijakan privasi</Link>
                </nav>
                <small v-if="!authPage" class="copyright text-xs text-pencil"
                    >© {{ new Date().getFullYear() }} titip.moment</small
                >
            </div>
        </footer>
    </div>
</template>

<style scoped>
.page-width {
    width: min(90%, 76rem);
    margin-inline: auto;
}
header a,
header nav button,
footer a {
    display: inline-flex;
    align-items: center;
    min-height: 2.75rem;
}
#mobile-nav {
    max-height: calc(100vh - 4.25rem);
    max-height: calc(100dvh - 4.25rem);
}
#mobile-nav > button {
    min-height: 3rem;
}
@media (min-width: 32rem) and (max-height: 30rem) {
    #mobile-nav {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        grid-template-rows: repeat(4, auto);
        column-gap: 1.5rem;
    }
    #mobile-nav > button {
        grid-column: 1;
        min-height: 2.75rem;
    }
    #mobile-nav > div {
        grid-area: 1 / 2 / -1;
        align-self: center;
        margin: 0;
        padding: 0;
        border: 0;
    }
}
header a:not(.account):hover,
header nav button:hover,
footer a:hover {
    color: var(--color-stamp);
}
.account {
    justify-content: center;
    align-items: center;
    min-height: 2.75rem;
    padding: 0.7rem 1.25rem;
    border-radius: 99px;
    color: white;
    background: var(--color-stamp);
}
.account:hover {
    background: #991f18;
}
.footer-grid {
    display: grid;
    justify-items: center;
    align-items: center;
    padding-block: 1.6rem max(1.6rem, env(safe-area-inset-bottom));
}
.policies {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-wrap: wrap;
    font-size: clamp(0.8rem, 3.6vw, 0.9rem);
}
.policies a + a::before {
    content: '';
    height: 0.9rem;
    width: 1px;
    margin-inline: clamp(0.6rem, 3.2vw, 1.25rem);
    background: #26221f40;
}
.copyright {
    margin-top: 0.75rem;
}
@media (min-width: 45rem) {
    .footer-grid {
        grid-template-columns: 1fr auto;
        justify-items: start;
    }
    .contact {
        justify-self: end;
        grid-column: 2;
        grid-row: 1;
    }
    .brand ~ .policies {
        grid-column: 2;
        grid-row: 2;
        justify-self: end;
    }
    .copyright {
        grid-column: 1;
        grid-row: 2;
        margin: 0;
    }
}
</style>
