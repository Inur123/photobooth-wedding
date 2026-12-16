<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import SectionButton from '@/components/SectionButton.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { privacy, terms } from '@/routes';

defineProps<{
    title: string;
    intro: string;
    sections: {
        number: string;
        title: string;
        paragraphs: string[];
        bullets?: string[];
    }[];
}>();

const page = usePage();
</script>

<template>
    <Head :title="title" />
    <PublicLayout>
        <main class="mx-auto w-[90%] max-w-5xl py-9 sm:py-14 lg:py-20">
            <nav
                class="mb-7 flex flex-wrap items-center gap-x-6 text-sm font-semibold text-pencil"
                aria-label="Dokumen layanan"
            >
                <Link
                    :href="terms()"
                    :aria-current="
                        page.component === 'TermsOfService' ? 'page' : undefined
                    "
                    >Ketentuan layanan</Link
                >
                <Link
                    :href="privacy()"
                    :aria-current="
                        page.component === 'PrivacyPolicy' ? 'page' : undefined
                    "
                    >Kebijakan privasi</Link
                >
            </nav>
            <h1
                class="font-display text-[clamp(2.25rem,5vw,4rem)] leading-tight font-semibold tracking-tight text-balance"
            >
                {{ title }}
            </h1>
            <p class="mt-4 max-w-2xl leading-relaxed text-pencil sm:text-lg">
                {{ intro }}
            </p>
            <p class="mt-5 text-sm text-pencil">
                Diperbarui <time datetime="2026-12-14">14 Desember 2026</time>
            </p>
            <div
                class="mt-8 border-t border-print/20 sm:mt-12 lg:grid lg:grid-cols-[16rem_1fr] lg:gap-14"
            >
                <nav
                    class="sticky top-28 hidden self-start lg:block"
                    aria-label="Isi halaman"
                >
                    <SectionButton
                        v-for="section in sections"
                        :key="section.number"
                        :section="'bagian-' + section.number"
                        class="flex w-full items-baseline gap-3 py-3 text-left text-sm font-medium text-pencil"
                    >
                        <span class="font-mono text-xs text-stamp">{{
                            section.number
                        }}</span>
                        {{ section.title }}
                    </SectionButton>
                </nav>
                <article class="min-w-0 divide-y divide-print/15">
                    <section
                        v-for="section in sections"
                        :id="'bagian-' + section.number"
                        tabindex="-1"
                        :key="section.number"
                        class="py-7 sm:py-9"
                    >
                        <h2
                            class="mb-4 font-display text-2xl leading-tight font-semibold tracking-tight sm:text-3xl"
                        >
                            {{ section.title }}
                        </h2>
                        <p
                            v-for="text in section.paragraphs"
                            :key="text"
                            class="mt-3 leading-[1.8] text-stone-700"
                        >
                            {{ text }}
                        </p>
                        <ul
                            v-if="section.bullets"
                            class="mt-4 list-disc space-y-3 pl-5 leading-[1.8] text-stone-700 marker:text-stamp"
                        >
                            <li
                                v-for="bullet in section.bullets"
                                :key="bullet"
                                class="pl-1"
                            >
                                {{ bullet }}
                            </li>
                        </ul>
                    </section>
                </article>
            </div>
        </main>
    </PublicLayout>
</template>

<style scoped>
main > nav a {
    display: inline-flex;
    align-items: center;
    min-height: 2.75rem;
}
nav a:hover,
nav button:hover {
    color: var(--color-stamp);
}
nav [aria-current] {
    color: var(--color-stamp);
    text-decoration: underline;
    text-underline-offset: 0.5rem;
}
</style>
