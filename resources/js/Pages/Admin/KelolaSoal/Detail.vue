<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, CheckCircle2 } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps<{
    sPage: number;
    soalData: {
        id_soal: number;
        soal: string;
        a: string;
        b: string;
        c: string;
        d?: string;
        knc_jawaban?: string;
        gambar?: string;
    } | null;
}>();

const backUrl = props.sPage === 1 ? '/kelola-soal-12' : '/kelola-soal-2';
</script>

<template>
    <Head title="Detail Soal" />

    <AdminLayout title="Detail Soal">
        <div class="space-y-4">
            <Link
                :href="backUrl"
                class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3.5 py-2 text-xs font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800"
            >
                <ArrowLeft class="h-3.5 w-3.5" />
                <span>Kembali ke Daftar Soal</span>
            </Link>

            <div v-if="soalData" class="space-y-5 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="prose prose-sm max-w-none text-gray-900 dark:text-white/90" v-html="soalData.soal" />

                <img
                    v-if="soalData.gambar"
                    :src="`/assets/foto/${soalData.gambar}`"
                    alt="Gambar Soal"
                    class="max-h-72 rounded-xl border border-gray-200 object-contain p-1 dark:border-gray-700"
                />

                <div class="space-y-2.5 text-sm">
                    <div
                        v-for="opt in [
                            { key: 'A', val: soalData.a },
                            { key: 'B', val: soalData.b },
                            { key: 'C', val: soalData.c },
                            ...(sPage === 1 ? [{ key: 'D', val: soalData.d }] : []),
                        ]"
                        :key="opt.key"
                        :class="[
                            'flex items-center justify-between rounded-xl border px-4 py-2.5',
                            sPage === 1 && soalData.knc_jawaban === opt.key
                                ? 'border-success-200 bg-success-50 text-success-700 dark:border-success-500/30 dark:bg-success-500/15 dark:text-success-400'
                                : 'border-gray-200 bg-gray-50 text-gray-700 dark:border-gray-800 dark:bg-white/[0.02] dark:text-gray-300',
                        ]"
                    >
                        <span>
                            <strong class="mr-2 font-semibold">{{ opt.key }}.</strong>{{ opt.val }}
                        </span>
                        <CheckCircle2
                            v-if="sPage === 1 && soalData.knc_jawaban === opt.key"
                            class="h-4 w-4 shrink-0 text-success-600 dark:text-success-400"
                        />
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
