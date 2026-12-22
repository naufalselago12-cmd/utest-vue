<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Award, CheckCircle2, Home } from 'lucide-vue-next';
import PesertaLayout from '@/Layouts/PesertaLayout.vue';
</script>

<template>
    <Head title="Tes Selesai" />

    <PesertaLayout title="Tes Selesai">
        <div class="mx-auto max-w-xl rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                <CheckCircle2 class="h-8 w-8" />
            </div>
            <h1 class="mt-4 text-2xl font-bold text-slate-900">Terima Kasih!</h1>
            <p class="mt-2 text-sm text-slate-600">
                Seluruh rangkaian psikotes Anda telah berhasil disimpan.
            </p>

            <div class="mt-6 flex flex-wrap justify-center gap-3">
                <Link
                    href="/hasil-disc"
                    class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700"
                >
                    <Award class="h-4 w-4" />
                    <span>Lihat Hasil Tes</span>
                </Link>
                <Link
                    href="/dashboard"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                >
                    <Home class="h-4 w-4" />
                    <span>Kembali ke Dashboard</span>
                </Link>
            </div>
        </div>
    </PesertaLayout>
</template>
