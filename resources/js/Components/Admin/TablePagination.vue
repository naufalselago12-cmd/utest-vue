<script setup lang="ts">
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';

defineProps<{
    currentPage: number;
    totalPages: number;
    startItem: number;
    endItem: number;
    totalItems: number;
    visiblePages: (number | '...')[];
    unitLabel?: string;
}>();

defineEmits<{
    (e: 'update:currentPage', page: number): void;
}>();
</script>

<template>
    <div
        v-if="totalItems > 0"
        class="flex flex-col items-center justify-between gap-3 border-t border-gray-200 px-5 py-3.5 dark:border-gray-800 sm:flex-row"
    >
        <p class="text-xs text-gray-500 tabular-nums dark:text-gray-400">
            Menampilkan <span class="font-semibold text-gray-800 dark:text-white/90">{{ startItem }}</span>–<span class="font-semibold text-gray-800 dark:text-white/90">{{ endItem }}</span> dari
            <span class="font-semibold text-gray-800 dark:text-white/90">{{ totalItems }}</span> {{ unitLabel ?? 'data' }}
        </p>

        <div class="flex items-center gap-1">
            <button
                type="button"
                :disabled="currentPage === 1"
                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600 shadow-theme-xs transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700"
                aria-label="Halaman Sebelumnya"
                @click="$emit('update:currentPage', currentPage - 1)"
            >
                <ChevronLeft class="h-4 w-4" />
            </button>

            <template v-for="(p, i) in visiblePages" :key="i">
                <span v-if="p === '...'" class="px-1.5 text-xs text-gray-400">...</span>
                <button
                    v-else
                    type="button"
                    :class="[
                        'inline-flex h-8 min-w-8 items-center justify-center rounded-lg px-2.5 text-xs font-medium tabular-nums transition',
                        currentPage === p
                            ? 'bg-brand-500 text-white shadow-theme-xs'
                            : 'border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700',
                    ]"
                    @click="$emit('update:currentPage', p)"
                >
                    {{ p }}
                </button>
            </template>

            <button
                type="button"
                :disabled="currentPage === totalPages"
                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600 shadow-theme-xs transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700"
                aria-label="Halaman Berikutnya"
                @click="$emit('update:currentPage', currentPage + 1)"
            >
                <ChevronRight class="h-4 w-4" />
            </button>
        </div>
    </div>
</template>
