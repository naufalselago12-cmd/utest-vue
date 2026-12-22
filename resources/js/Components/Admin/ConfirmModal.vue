<script setup lang="ts">
import { AlertTriangle, X } from 'lucide-vue-next';

defineProps<{
    open: boolean;
    title?: string;
    message: string;
    confirmLabel?: string;
}>();

defineEmits<{
    (e: 'confirm'): void;
    (e: 'cancel'): void;
}>();
</script>

<template>
    <div
        v-if="open"
        class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-4 backdrop-blur-xs"
        @click.self="$emit('cancel')"
    >
        <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-lg dark:border-gray-800 dark:bg-gray-900">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-500">
                        <AlertTriangle class="h-5 w-5" />
                    </div>
                    <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">
                        {{ title ?? 'Konfirmasi Hapus' }}
                    </h3>
                </div>
                <button
                    type="button"
                    class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-800"
                    @click="$emit('cancel')"
                >
                    <X class="h-4 w-4" />
                </button>
            </div>

            <p class="mt-3 text-sm text-gray-600 dark:text-gray-300">{{ message }}</p>

            <div class="mt-6 flex justify-end gap-2">
                <button
                    type="button"
                    class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700"
                    @click="$emit('cancel')"
                >
                    Batal
                </button>
                <button
                    type="button"
                    class="rounded-lg bg-error-600 px-4 py-2 text-sm font-medium text-white shadow-theme-xs transition hover:bg-error-700"
                    @click="$emit('confirm')"
                >
                    {{ confirmLabel ?? 'Hapus' }}
                </button>
            </div>
        </div>
    </div>
</template>
