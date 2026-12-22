<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { AlertCircle, CheckCircle2, ClipboardCheck } from 'lucide-vue-next';
import type { SharedPageProps } from '@/types';

defineProps<{
    subtitle?: string;
}>();

const page = usePage<SharedPageProps>();

const errorMessage = computed(() => {
    const code = page.props.flash?.error;
    if (!code) return null;
    const map: Record<string, string> = {
        invalid_user: 'Username atau password salah.',
        invalid_level: 'Pengguna tidak sah.',
        invalid_age: 'Umur tidak mencukupi. Umur minimal 17 tahun.',
    };
    return map[code] ?? code;
});

const successMessage = computed(() => page.props.flash?.success ?? null);
</script>

<template>
    <div class="min-h-screen bg-slate-50 lg:grid lg:grid-cols-12">
        <aside class="relative hidden flex-col justify-between overflow-hidden bg-gradient-to-br from-indigo-700 via-indigo-800 to-slate-900 p-10 text-white lg:col-span-5 lg:flex">
            <div />

            <div class="space-y-4">
                <h1 class="text-3xl font-bold leading-tight">
                    Sistem Asesmen &amp; Psikotes Terintegrasi
                </h1>
                <p class="max-w-md text-sm leading-relaxed text-indigo-100/90">
                    {{ subtitle ?? 'Kerjakan tes psikotes dengan nyaman, terstruktur, dan akurat dalam satu platform.' }}
                </p>
            </div>

            <p class="text-xs text-indigo-200/80">
                &copy; {{ new Date().getFullYear() }} Psikotes Online. All rights reserved.
            </p>
        </aside>

        <main class="flex min-h-screen items-center justify-center px-4 py-10 sm:px-6 lg:col-span-7 lg:px-12">
            <div class="w-full max-w-xl">
                <div class="mb-6 flex items-center gap-2.5 lg:hidden">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-600 text-white">
                        <ClipboardCheck class="h-5 w-5" />
                    </div>
                    <span class="text-lg font-bold text-slate-900">Psikotes Online</span>
                </div>

                <div
                    v-if="errorMessage"
                    class="mb-5 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
                    role="alert"
                >
                    <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" />
                    <span>{{ errorMessage }}</span>
                </div>

                <div
                    v-if="successMessage"
                    class="mb-5 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"
                    role="status"
                >
                    <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0" />
                    <span>{{ successMessage }}</span>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                    <slot />
                </div>
            </div>
        </main>
    </div>
</template>
