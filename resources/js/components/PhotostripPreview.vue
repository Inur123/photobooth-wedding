<script setup lang="ts">
import {
    computed,
    onMounted,
    ref,
    shallowRef,
    useTemplateRef,
    watchEffect,
} from 'vue';
import { drawPhotobooth } from '@/lib/photobooth';

const themes = [
    {
        name: 'Merah',
        primary: '#342622',
        neutral: '#fcf3e8',
        accent: '#c62620',
    },
    {
        name: 'Hijau',
        primary: '#254133',
        neutral: '#d9e6c1',
        accent: '#416035',
    },
    {
        name: 'Malam',
        primary: '#faf6f2',
        neutral: '#23212a',
        accent: '#fdcd8b',
    },
];
const theme = ref(themes[0]);
const poses = ref(3);
const names = ref('Dita & Dimas');
const canvas = useTemplateRef('canvas');
const shots = shallowRef<HTMLImageElement[]>([]);
const failed = ref(false);
const label = computed(() => names.value.trim() || 'Nama acara');

async function loadExample() {
    failed.value = false;
    try {
        const images = await Promise.all(
            [6, 12, 11, 5].map(async (number) => {
                const image = new Image();
                image.src =
                    '/images/stitch/img-' +
                    String(number).padStart(2, '0') +
                    '.jpg';
                await image.decode();
                return image;
            }),
        );
        await document.fonts.ready;
        shots.value = images;
    } catch {
        failed.value = true;
    }
}

onMounted(loadExample);

watchEffect(() => {
    if (!canvas.value || !shots.value.length) return;
    try {
        drawPhotobooth(
            canvas.value,
            {
                party_one_name: label.value,
                party_two_name: null,
                event_date: '2026-12-12',
                colors: theme.value,
            },
            poses.value,
            shots.value.slice(0, poses.value),
            { scale: 0.65 },
        );
    } catch {
        failed.value = true;
    }
});
</script>

<template>
    <div class="proof">
        <div class="controls">
            <h2>Coba bingkai foto</h2>
            <p class="mt-4 max-w-md leading-relaxed text-pencil">
                Tulis nama acaramu dan pilih jumlah pose untuk melihat hasilnya.
                Pilihan pose dan warna mengikuti paket.
            </p>
            <div class="mt-7 grid max-w-md gap-5 text-sm font-semibold">
                <label>
                    Nama acara
                    <input
                        v-model="names"
                        maxlength="48"
                        class="mt-2 block min-h-12 w-full rounded-lg border border-stone-400 bg-white px-4 text-base font-medium"
                    />
                </label>
                <fieldset>
                    <legend>Jumlah pose</legend>
                    <div class="mt-2 grid grid-cols-4 gap-2">
                        <button
                            v-for="n in 4"
                            :key="n"
                            type="button"
                            :aria-pressed="poses === n"
                            class="min-h-12 rounded-lg border border-stone-400 hover:border-print aria-pressed:border-print aria-pressed:bg-print aria-pressed:text-white"
                            @click="poses = n"
                        >
                            {{ n }}<span class="sr-only"> pose</span>
                        </button>
                    </div>
                </fieldset>
                <fieldset>
                    <legend>Warna bingkai</legend>
                    <div class="mt-1 flex flex-wrap gap-x-4">
                        <button
                            v-for="color in themes"
                            :key="color.name"
                            type="button"
                            :aria-pressed="theme.name === color.name"
                            class="inline-flex min-h-12 items-center gap-2"
                            @click="theme = color"
                        >
                            <span
                                class="size-6 rounded-full border border-black/10"
                                :class="{
                                    'ring-2 ring-print ring-offset-2':
                                        theme.name === color.name,
                                }"
                                :style="{ background: color.accent }"
                            ></span>
                            {{ color.name }}
                        </button>
                    </div>
                </fieldset>
            </div>
        </div>
        <div class="stage">
            <div v-if="failed" role="alert" class="text-center">
                <p>Contoh foto belum bisa ditampilkan.</p>
                <button
                    type="button"
                    class="min-h-12 underline"
                    @click="loadExample"
                >
                    Coba lagi
                </button>
            </div>
            <p v-else-if="!shots.length" role="status">
                Menyiapkan contoh foto…
            </p>
            <canvas
                v-show="!failed && shots.length"
                ref="canvas"
                role="img"
                :aria-label="
                    label + ', ' + poses + ' pose, bingkai ' + theme.name
                "
            />
        </div>
    </div>
</template>

<style scoped>
.proof {
    display: grid;
    gap: 2rem;
    align-items: center;
}
.stage {
    height: clamp(22rem, 93vw, 31rem);
    background: #ece2d1;
    display: grid;
    place-items: center;
    padding: 1.75rem;
    border-radius: 0.75rem;
    grid-template: minmax(0, 1fr) / minmax(0, 1fr);
}
canvas {
    max-width: 100%;
    max-height: 100%;
    transform: rotate(-3deg);
    box-shadow:
        0 10px 22px #53361d26,
        1px 2px 3px #381f1226;
}
@media (min-width: 46rem) {
    .proof {
        grid-template-columns: 1fr 1fr;
        gap: 8%;
    }
    .stage {
        grid-area: 1 / 1;
        height: clamp(28rem, 41vw, 34rem);
    }
}
</style>
