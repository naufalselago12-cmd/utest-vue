<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, Home } from 'lucide-vue-next';
import PesertaLayout from '@/Layouts/PesertaLayout.vue';

defineProps<{
    dataTes1: Array<{
        benar?: string;
        salah?: string;
        kosong?: string;
        score?: string;
        keterangan?: string;
    }>;
    dataTes2: Array<{
        score?: string;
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
}>();
</script>

<template>
    <Head title="Hasil Tes" />

    <PesertaLayout title="Hasil Asesmen">
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">Ringkasan Hasil Tes</h1>
                    <p class="text-sm text-slate-500">Rekap hasil Tes 1, Tes 2, dan profil kepribadian DISC.</p>
                </div>
                <div class="flex gap-2.5">
                    <Link
                        href="/hasil-papi"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                    >
                        <span>Hasil PAPI</span>
                        <ArrowRight class="h-4 w-4" />
                    </Link>
                    <Link
                        href="/dashboard"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        <Home class="h-4 w-4" />
                        <span>Dashboard</span>
                    </Link>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="text-base font-bold text-slate-900">Hasil Tes 1</h2>
                    <div v-if="dataTes1.length" class="mt-4 grid grid-cols-2 gap-3 text-sm">
                        <div class="rounded-xl bg-slate-50 p-3">
                            <p class="text-slate-500">Benar</p>
                            <p class="font-bold text-slate-900">{{ dataTes1[0].benar }}</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-3">
                            <p class="text-slate-500">Salah</p>
                            <p class="font-bold text-slate-900">{{ dataTes1[0].salah }}</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-3">
                            <p class="text-slate-500">Skor</p>
                            <p class="font-bold text-indigo-700">{{ dataTes1[0].score }}</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-3">
                            <p class="text-slate-500">Keterangan</p>
                            <p class="font-bold text-slate-900">{{ dataTes1[0].keterangan }}</p>
                        </div>
                    </div>
                    <p v-else class="mt-3 text-sm text-slate-500">Belum ada data Tes 1.</p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="text-base font-bold text-slate-900">Hasil Tes 2</h2>
                    <div v-if="dataTes2.length" class="mt-4 rounded-xl bg-indigo-50 p-4">
                        <p class="text-sm text-indigo-700">Total Poin</p>
                        <p class="text-2xl font-bold text-indigo-900">{{ dataTes2[0].score }}</p>
                    </div>
                    <p v-else class="mt-3 text-sm text-slate-500">Belum ada data Tes 2.</p>
                </div>
            </div>

            <div v-if="disc" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-slate-900">Profil Kepribadian DISC</h2>
                    <span
                        v-if="disc.hasData && disc.highestName && disc.highestName !== '-'"
                        class="inline-flex rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700"
                    >
                        Dominan: {{ disc.highestKey }} ({{ disc.highestName }})
                    </span>
                </div>

                <div v-if="disc.hasData" class="mt-4 space-y-4 text-sm text-slate-700">
                    <div v-if="disc.result" class="grid grid-cols-4 gap-3">
                        <div
                            v-for="k in ['D', 'I', 'S', 'C']"
                            :key="k"
                            class="rounded-xl bg-slate-50 p-3 text-center"
                        >
                            <p class="text-xs font-semibold text-slate-500">{{ k }}</p>
                            <p class="mt-1 text-lg font-bold text-slate-900 tabular-nums">
                                {{ disc.result[k]?.[3] ?? 0 }}
                            </p>
                            <p class="text-[11px] text-slate-500 tabular-nums">
                                M: {{ disc.result[k]?.[1] ?? 0 }} · L: {{ disc.result[k]?.[2] ?? 0 }}
                            </p>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <p>
                            <strong class="text-slate-900">Tipe Karakter:</strong>
                            {{ disc.character || '-' }}
                            <span v-if="disc.type" class="ml-1.5 text-xs text-slate-500">({{ disc.type }})</span>
                        </p>
                        <p v-if="disc.behaviour">
                            <strong class="text-slate-900">Perilaku:</strong> {{ disc.behaviour }}
                        </p>
                        <p v-if="disc.description" class="leading-relaxed">{{ disc.description }}</p>
                        <p v-if="disc.jobs" class="leading-relaxed">
                            <strong class="text-slate-900">Rekomendasi Pekerjaan:</strong> {{ disc.jobs }}
                        </p>
                    </div>
                </div>
                <p v-else class="mt-3 text-sm text-slate-500">Data DISC belum tersedia.</p>
            </div>
        </div>
    </PesertaLayout>
</template>
