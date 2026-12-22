<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Home } from 'lucide-vue-next';
import PesertaLayout from '@/Layouts/PesertaLayout.vue';

defineProps<{
    rows: Array<{
        aspect: string;
        role: string;
        interprestation: string;
    }>;
}>();
</script>

<template>
    <Head title="Hasil PAPI Kostick" />

    <PesertaLayout title="Hasil PAPI Kostick">
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">Hasil Tes 4 (PAPI Kostick)</h1>
                    <p class="text-sm text-slate-500">Gambaran karakter dan kecenderungan dalam bekerja.</p>
                </div>
                <Link
                    href="/dashboard"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                >
                    <Home class="h-4 w-4" />
                    <span>Kembali ke Dashboard</span>
                </Link>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-600">
                        <tr>
                            <th class="px-5 py-3.5">Aspek</th>
                            <th class="px-5 py-3.5">Peran</th>
                            <th class="px-5 py-3.5">Interpretasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="(r, idx) in rows" :key="idx" class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 font-semibold text-slate-900">{{ r.aspect }}</td>
                            <td class="px-5 py-3.5 text-slate-700">{{ r.role }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ r.interprestation }}</td>
                        </tr>
                        <tr v-if="!rows.length">
                            <td colspan="3" class="px-5 py-6 text-center text-slate-500">Data PAPI belum tersedia.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </PesertaLayout>
</template>
