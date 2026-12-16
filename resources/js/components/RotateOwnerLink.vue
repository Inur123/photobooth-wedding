<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.vue';
import { Button } from '@/components/ui/button';

import { rotate as rotateOwnerLink } from '@/routes/event/owner';

const props = defineProps<{ eventId: string }>();
const pending = ref(false);
function rotate() {
    pending.value = true;
    router.patch(
        rotateOwnerLink.url(props.eventId),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                pending.value = false;
            },
        },
    );
}
</script>

<template>
    <ConfirmDeleteDialog
        title="Ganti tautan pribadi?"
        description="Tautan dan sesi dari tautan lama akan berhenti berfungsi. Tautan baru berlaku 30 hari atau sampai galeri berakhir."
        confirm-label="Ganti tautan"
        @confirm="rotate"
    >
        <Button type="button" variant="outline" size="sm" :disabled="pending"
            >Ganti tautan pribadi</Button
        >
    </ConfirmDeleteDialog>
</template>
