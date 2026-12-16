<script setup lang="ts">
import { ref, watch } from 'vue';
import {
    Pagination,
    PaginationFirst,
    PaginationLast,
    PaginationNext,
    PaginationPrev,
} from '@/components/ui/pagination';
import { formatCount } from '@/lib/utils';

export type PageInfo = {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
};

const props = defineProps<{ pagination: PageInfo; label: string }>();
const emit = defineEmits<{ change: [page: number] }>();
const page = ref('');

function reset() {
    page.value = formatCount(props.pagination.current_page);
}

watch(() => props.pagination.current_page, reset, { immediate: true });

function jump() {
    const target = Number(page.value.replaceAll('.', ''));
    reset();
    if (
        Number.isSafeInteger(target) &&
        target > 0 &&
        target <= props.pagination.last_page &&
        target !== props.pagination.current_page
    ) {
        emit('change', target);
    }
}
</script>

<template>
    <div
        v-if="pagination.total"
        class="@container/pager border-t border-border py-3 tabular-nums"
    >
        <div
            class="flex flex-col items-center gap-2 @min-[35rem]/pager:flex-row @min-[35rem]/pager:justify-between"
        >
            <p
                class="text-center text-xs text-muted-foreground"
                aria-live="polite"
            >
                {{ formatCount(pagination.from ?? 0) }}–{{
                    formatCount(pagination.to ?? 0)
                }}
                dari {{ formatCount(pagination.total) }} {{ label }}
            </p>
            <Pagination
                v-if="pagination.last_page > 1"
                :aria-label="'Halaman ' + label"
                class="flex items-center justify-center gap-1"
                :total="pagination.total"
                :items-per-page="pagination.per_page"
                :page="pagination.current_page"
                @update:page="emit('change', $event)"
            >
                <PaginationFirst class="size-11 @max-[18rem]/pager:hidden" />
                <PaginationPrev class="size-11" />
                <form
                    class="flex items-center gap-1 px-1 text-sm"
                    @submit.prevent="jump"
                >
                    <input
                        v-model="page"
                        inputmode="numeric"
                        enterkeyhint="go"
                        :aria-label="'Ke halaman ' + label"
                        class="h-11 w-14 rounded-md border border-input bg-background text-center font-semibold text-foreground focus-visible:ring-2 focus-visible:ring-ring"
                        @focus="($event.target as HTMLInputElement).select()"
                        @blur="reset"
                        @keydown.esc="reset"
                    />
                    <span class="text-muted-foreground"
                        >/ {{ formatCount(pagination.last_page) }}</span
                    >
                </form>
                <PaginationNext class="size-11" />
                <PaginationLast class="size-11 @max-[18rem]/pager:hidden" />
            </Pagination>
        </div>
    </div>
</template>
