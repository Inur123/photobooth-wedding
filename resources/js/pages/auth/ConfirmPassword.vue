<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AuthSimpleLayout from '@/layouts/auth/AuthSimpleLayout.vue';
import { dashboard } from '@/routes';
import { store } from '@/routes/password/confirm';
</script>

<template>
    <AuthSimpleLayout
        current-tab="confirm"
        title="Konfirmasi kata sandi"
        description="Masukkan kata sandi akunmu untuk melanjutkan."
    >
        <Head title="Konfirmasi kata sandi" />
        <Form
            v-bind="store.form()"
            :reset-on-error="['password']"
            v-slot="{ errors, processing }"
            class="space-y-4"
        >
            <div class="space-y-2">
                <Label for="password">Kata Sandi</Label>
                <PasswordInput
                    id="password"
                    name="password"
                    autocomplete="current-password"
                    required
                    autofocus
                    class="min-h-11 text-base"
                    :aria-invalid="!!errors.password"
                    aria-describedby="password-error"
                />
                <InputError id="password-error" :message="errors.password" />
            </div>
            <Button
                type="submit"
                class="min-h-11 w-full"
                :disabled="processing"
            >
                <Spinner v-if="processing" />
                Konfirmasi
            </Button>
            <Button as-child variant="outline" class="min-h-11 w-full">
                <Link :href="dashboard()">Kembali ke dashboard</Link>
            </Button>
        </Form>
    </AuthSimpleLayout>
</template>
