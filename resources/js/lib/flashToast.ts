import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';

export function notifyAuthError(message: string): void {
    toast.error(message, { id: message });
}

export function initializeFlashToast(): void {
    router.on('flash', (event) => {
        const data = event.detail.flash.toast;

        if (!data) {
            return;
        }

        toast[data.type](data.message);
    });
}
