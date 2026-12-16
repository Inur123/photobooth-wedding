<script lang="ts">
const waiting = new Set<() => void>();
let loading = 0;

function startNext() {
    while (loading < 2 && waiting.size) {
        const next = waiting.values().next().value;
        if (!next) break;
        waiting.delete(next);
        next();
    }
}
</script>

<script setup lang="ts">
import { useIntersectionObserver } from '@vueuse/core';
import { onBeforeUnmount, ref, useTemplateRef } from 'vue';

const props = defineProps<{
    url: string;
    thumbnail?: string | null;
    preview?: string;
    alt: string;
}>();
const emit = defineEmits<{ load: []; error: [] }>();
const image = useTemplateRef<HTMLImageElement>('image');
const source = ref(props.preview);
let active = false;

function start() {
    active = true;
    loading++;
    source.value = props.thumbnail || props.url;
}

function release() {
    waiting.delete(start);
    if (active) {
        active = false;
        loading--;
        startNext();
    }
}

const { stop } = useIntersectionObserver(
    image,
    ([entry]) => {
        if (source.value) return;
        if (entry?.isIntersecting) {
            waiting.add(start);
            startNext();
        } else {
            waiting.delete(start);
        }
    },
    { rootMargin: '120px' },
);

function loaded() {
    stop();
    release();
    emit('load');
}

function failed() {
    if (!active) {
        waiting.add(start);
        startNext();
    } else if (source.value !== props.url) {
        source.value = props.url;
    } else {
        stop();
        release();
        emit('error');
    }
}

onBeforeUnmount(release);
</script>

<template>
    <img
        ref="image"
        :src="source"
        :alt="alt"
        decoding="async"
        @load="loaded"
        @error="failed"
    />
</template>
