<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Camera } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';

defineProps<{
    dataFoto: Array<{
        foto_tes1?: string | null;
        foto_tes2?: string | null;
        foto_tes3?: string | null;
        foto_tes4?: string | null;
    }>;
    dataTes1: Array<{
        nama?: string;
        benar?: string;
        salah?: string;
        kosong?: string;
        score?: string;
        keterangan?: string;
        waktu?: string;
        wm1?: number;
        wm2?: number;
        wm3?: number;
        wm4?: number;
    }>;
    dataTes2: Array<{
        score?: string;
        waktu?: string;
    }>;
    disc: {
        hasData?: boolean;
        highestKey?: string;
        highestName?: string;
        type?: string | null;
        character?: string | null;
        behaviour?: string | null;
        description?: string | null;
        jobs?: string | null;
        result?: Record<string, Record<number, number>>;
    } | null;
    papiRows: Array<{
        aspect: string;
        role: string;
        interprestation: string;
    }>;
}>();
</script>

<template>
    <Head title="Detail Hasil Peserta" />

    <AdminLayout title="Detail Hasil Peserta">
        <div class="space-y-6">
            <Link
                href="/hasil-tes"
                class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3.5 py-2 text-xs font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800"
            >
                <ArrowLeft class="h-3.5 w-3.5" />
                <span>Kembali ke Daftar Hasil Tes</span>
            </Link>

            <div v-if="dataFoto.length" class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="flex items-center gap-2.5">
                    <Camera class="h-4.5 w-4.5 text-brand-500" />
                    <h2 class="text-base font-semibold text-gray-800 dark:text-white/90">Foto Proctoring Webcam</h2>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-4">
                    <div
                        v-for="(foto, idx) in [dataFoto[0].foto_tes1, dataFoto[0].foto_tes2, dataFoto[0].foto_tes3, dataFoto[0].foto_tes4]"
                        :key="idx"
                    >
                        <p class="mb-1.5 text-xs font-medium text-gray-500 dark:text-gray-400">Tahap {{ idx + 1 }}</p>
                        <img
                            v-if="foto"
                            :src="`/assets/fotowebcam/${foto}`"
                            :alt="`Foto Tahap ${idx + 1}`"
                            class="aspect-[4/3] w-full rounded-xl border border-gray-200 bg-gray-50 object-contain dark:border-gray-700 dark:bg-gray-900"
                        />
                        <div
                            v-else
                            class="flex aspect-[4/3] items-center justify-center rounded-xl border border-dashed border-gray-200 bg-gray-50 text-xs text-gray-400 dark:border-gray-800 dark:bg-white/[0.02]"
                        >
                            Tidak ada
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                    <h2 class="text-base font-semibold text-gray-800 dark:text-white/90">Hasil Tes 1</h2>
                    <div v-if="dataTes1.length" class="mt-4 space-y-2.5 text-sm text-gray-600 dark:text-gray-300">
                        <p><strong class="text-gray-800 dark:text-white/90">Nama:</strong> {{ dataTes1[0].nama }}</p>
                        <p class="tabular-nums">
                            <strong class="text-gray-800 dark:text-white/90">Benar / Salah / Kosong:</strong>
                            {{ dataTes1[0].benar }} / {{ dataTes1[0].salah }} / {{ dataTes1[0].kosong }}
                        </p>
                        <p class="tabular-nums">
                            <strong class="text-gray-800 dark:text-white/90">Skor:</strong>
                            <span class="ml-1.5 inline-flex rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                                {{ dataTes1[0].score }}
                            </span>
                            <span class="ml-1.5">({{ dataTes1[0].keterangan }})</span>
                        </p>
                        <p class="tabular-nums">
                            <strong class="text-gray-800 dark:text-white/90">Pindah Tab (wm 1–4):</strong>
                            {{ dataTes1[0].wm1 ?? 0 }}, {{ dataTes1[0].wm2 ?? 0 }}, {{ dataTes1[0].wm3 ?? 0 }}, {{ dataTes1[0].wm4 ?? 0 }}
                        </p>
                    </div>
                    <p v-else class="mt-3 text-sm text-gray-500 dark:text-gray-400">Belum ada data Tes 1.</p>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                    <h2 class="text-base font-semibold text-gray-800 dark:text-white/90">Hasil Tes 2</h2>
                    <div v-if="dataTes2.length" class="mt-4 space-y-2.5 text-sm text-gray-600 dark:text-gray-300">
                        <p class="tabular-nums"><strong class="text-gray-800 dark:text-white/90">Total Poin:</strong> {{ dataTes2[0].score }}</p>
                        <p class="tabular-nums"><strong class="text-gray-800 dark:text-white/90">Waktu:</strong> {{ dataTes2[0].waktu }}</p>
                    </div>
                    <p v-else class="mt-3 text-sm text-gray-500 dark:text-gray-400">Belum ada data Tes 2.</p>
                </div>
            </div>

            <div v-if="disc" class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-semibold text-gray-800 dark:text-white/90">Profil DISC</h2>
                    <span
                        v-if="disc.hasData && disc.highestName && disc.highestName !== '-'"
                        class="inline-flex rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-600 dark:bg-brand-500/15 dark:text-brand-400"
                    >
                        Dominan: {{ disc.highestKey }} ({{ disc.highestName }})
                    </span>
                </div>

                <div v-if="disc.hasData" class="mt-4 space-y-4 text-sm text-gray-600 dark:text-gray-300">
                    <div v-if="disc.result" class="grid grid-cols-4 gap-3">
                        <div
                            v-for="k in ['D', 'I', 'S', 'C']"
                            :key="k"
                            class="rounded-xl border border-gray-200 bg-gray-50 p-3 text-center dark:border-gray-800 dark:bg-gray-900/50"
                        >
                            <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">{{ k }}</p>
                            <p class="mt-1 text-lg font-bold text-gray-800 tabular-nums dark:text-white/90">
                                {{ disc.result[k]?.[3] ?? 0 }}
                            </p>
                            <p class="text-[11px] text-gray-500 tabular-nums dark:text-gray-400">
                                M: {{ disc.result[k]?.[1] ?? 0 }} · L: {{ disc.result[k]?.[2] ?? 0 }}
                            </p>
                        </div>
                    </div>

                    <div class="space-y-2.5">
                        <p>
                            <strong class="text-gray-800 dark:text-white/90">Karakter:</strong>
                            {{ disc.character || '-' }}
                            <span v-if="disc.type" class="ml-1.5 text-xs text-gray-500">({{ disc.type }})</span>
                        </p>
                        <p v-if="disc.behaviour">
                            <strong class="text-gray-800 dark:text-white/90">Perilaku:</strong> {{ disc.behaviour }}
                        </p>
                        <p v-if="disc.description" class="leading-relaxed">{{ disc.description }}</p>
                        <p v-if="disc.jobs" class="leading-relaxed">
                            <strong class="text-gray-800 dark:text-white/90">Rekomendasi Pekerjaan:</strong> {{ disc.jobs }}
                        </p>
                    </div>
                </div>
                <p v-else class="mt-3 text-sm text-gray-500 dark:text-gray-400">Data DISC belum tersedia.</p>
            </div>

            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="border-b border-gray-200 px-6 py-4 dark:border-gray-800">
                    <h2 class="text-base font-semibold text-gray-800 dark:text-white/90">Hasil PAPI Kostick</h2>
                </div>
                <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-800">
                    <thead class="bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase dark:bg-white/[0.02] dark:text-gray-400">
                        <tr>
                            <th class="px-5 py-3.5">Aspek</th>
                            <th class="px-5 py-3.5">Peran</th>
                            <th class="px-5 py-3.5">Interpretasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr v-for="(r, idx) in papiRows" :key="idx" class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                            <td class="px-5 py-3.5 font-medium text-gray-800 dark:text-white/90">{{ r.aspect }}</td>
                            <td class="px-5 py-3.5 text-gray-600 dark:text-gray-300">{{ r.role }}</td>
                            <td class="px-5 py-3.5 text-gray-600 dark:text-gray-400">{{ r.interprestation }}</td>
                        </tr>
                        <tr v-if="!papiRows.length">
                            <td colspan="3" class="px-5 py-8 text-center text-gray-500 dark:text-gray-400">Data PAPI belum tersedia.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AdminLayout>
</template>
