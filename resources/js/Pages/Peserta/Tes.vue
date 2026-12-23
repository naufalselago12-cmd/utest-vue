<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, CheckCircle2, Clock, FileText, ShieldCheck } from 'lucide-vue-next';
import PesertaLayout from '@/Layouts/PesertaLayout.vue';

defineProps<{
    jmlSoal: number;
    pengaturan: {
        nama_tes?: string;
        waktu_12?: number | string;
        waktu_2?: number | string;
        waktu_3?: number | string;
        waktu_4?: number | string;
        nilai_min?: number | string;
        peraturan?: string;
    } | null;
    sudahTes: number;
}>();
</script>

<template>
    <Head title="Informasi Tes" />

    <PesertaLayout title="Informasi Ujian">
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03] sm:p-8">
            <h2 class="text-2xl font-bold text-gray-800 dark:text-white/90">
                {{ pengaturan?.nama_tes || 'Psikotes Online' }}
            </h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Baca informasi dan ketentuan tes berikut sebelum memulai.
            </p>

            <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-900/50">
                    <div class="flex items-center gap-2 text-xs font-medium text-gray-500 dark:text-gray-400">
                        <FileText class="h-4 w-4 text-brand-500" />
                        <span>Jumlah Soal Tes 1</span>
                    </div>
                    <p class="mt-1.5 text-xl font-bold text-gray-800 tabular-nums dark:text-white/90">{{ jmlSoal }} Soal</p>
                </div>

                <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-900/50">
                    <div class="flex items-center gap-2 text-xs font-medium text-gray-500 dark:text-gray-400">
                        <Clock class="h-4 w-4 text-brand-500" />
                        <span>Durasi (Tahap 1 / 2 / 3 / 4)</span>
                    </div>
                    <p class="mt-1.5 text-lg font-bold text-gray-800 tabular-nums dark:text-white/90">
                        {{ pengaturan?.waktu_12 ?? 60 }} / {{ pengaturan?.waktu_2 ?? 60 }} / {{ pengaturan?.waktu_3 ?? 60 }} / {{ pengaturan?.waktu_4 ?? 60 }} Menit
                    </p>
                </div>

                <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-900/50">
                    <div class="flex items-center gap-2 text-xs font-medium text-gray-500 dark:text-gray-400">
                        <ShieldCheck class="h-4 w-4 text-brand-500" />
                        <span>Status Anda</span>
                    </div>
                    <p class="mt-1.5 text-xl font-bold text-gray-800 dark:text-white/90">
                        {{ sudahTes > 0 ? 'Sudah Tes' : 'Siap Tes' }}
                    </p>
                </div>
            </div>

            <div
                v-if="pengaturan?.peraturan"
                class="mt-6 rounded-xl border border-gray-200 bg-gray-50 p-4 text-sm text-gray-700 dark:border-gray-800 dark:bg-gray-900/50 dark:text-gray-300"
                v-html="pengaturan.peraturan"
            />

            <div class="mt-6 flex flex-wrap items-center justify-between gap-4 border-t border-gray-200 pt-5 dark:border-gray-800">
                <div v-if="sudahTes > 0" class="flex items-center gap-2 text-sm font-medium text-success-600 dark:text-success-500">
                    <CheckCircle2 class="h-4 w-4" />
                    <span>Anda sudah menyelesaikan rangkaian tes.</span>
                </div>
                <span v-else class="text-xs text-gray-500 dark:text-gray-400">Pastikan kamera aktif sebelum klik Mulai.</span>

                <div class="flex gap-3">
                    <Link
                        v-if="sudahTes > 0"
                        href="/hasil-disc"
                        class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700"
                    >
                        Lihat Hasil
                    </Link>
                    <Link
                        v-else
                        href="/foto-diri?t=1"
                        class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600"
                    >
                        <span>Mulai Tes Sekarang</span>
                        <ArrowRight class="h-4 w-4" />
                    </Link>
                </div>
            </div>
        </div>
    </PesertaLayout>
</template>
