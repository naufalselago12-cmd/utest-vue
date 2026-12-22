<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { Download, Search } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import TablePagination from '@/Components/Admin/TablePagination.vue';
import { usePagination } from '@/composables/usePagination';

interface LaporanRow {
    id_user?: number;
    username?: string;
    nama?: string;
    score?: string;
    benar?: string;
    salah?: string;
    kosong?: string;
    keterangan?: string;
    tanggal?: string;
}

const props = defineProps<{
    type: 'hasil_tes' | 'tes1' | 'tes2';
    title: string;
    nilai: LaporanRow[];
}>();

const search = ref('');
const typeRef = computed(() => props.type);

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) return props.nilai;
    return props.nilai.filter(
        (r) =>
            (r.nama ?? '').toLowerCase().includes(q) ||
            (r.username ?? '').toLowerCase().includes(q),
    );
});

const { currentPage, perPage, totalPages, paginated, startItem, endItem, visiblePages } = usePagination(filtered, [
    search,
    typeRef,
]);

const exportCsv = () => {
    const headers = ['No', 'Username', 'Nama', 'Skor', 'Keterangan', 'Tanggal'];
    const lines = [
        headers.join(','),
        ...filtered.value.map((r, i) =>
            [
                i + 1,
                `"${r.username ?? ''}"`,
                `"${r.nama ?? ''}"`,
                `"${r.score ?? ''}"`,
                `"${r.keterangan ?? ''}"`,
                `"${r.tanggal ?? ''}"`,
            ].join(','),
        ),
    ];
    const blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `laporan-${props.type}.csv`;
    a.click();
    URL.revokeObjectURL(url);
};
</script>

<template>
    <Head :title="title" />

    <AdminLayout :title="title">
        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-col gap-3 border-b border-gray-200 px-5 py-4 dark:border-gray-800 sm:flex-row sm:items-center sm:justify-between">
                <div class="inline-flex w-fit rounded-lg bg-gray-100 p-1 text-xs font-medium dark:bg-gray-800">
                    <Link
                        href="/laporan-hasil-tes"
                        :class="[
                            'rounded-md px-3.5 py-2 transition',
                            type === 'hasil_tes'
                                ? 'bg-white text-brand-600 shadow-theme-xs dark:bg-gray-900 dark:text-brand-400'
                                : 'text-gray-500 hover:text-gray-700 dark:text-gray-400',
                        ]"
                    >
                        Hasil Tes
                    </Link>
                    <Link
                        href="/laporan-tes-1"
                        :class="[
                            'rounded-md px-3.5 py-2 transition',
                            type === 'tes1'
                                ? 'bg-white text-brand-600 shadow-theme-xs dark:bg-gray-900 dark:text-brand-400'
                                : 'text-gray-500 hover:text-gray-700 dark:text-gray-400',
                        ]"
                    >
                        Laporan Tes 1
                    </Link>
                    <Link
                        href="/laporan-tes-2"
                        :class="[
                            'rounded-md px-3.5 py-2 transition',
                            type === 'tes2'
                                ? 'bg-white text-brand-600 shadow-theme-xs dark:bg-gray-900 dark:text-brand-400'
                                : 'text-gray-500 hover:text-gray-700 dark:text-gray-400',
                        ]"
                    >
                        Laporan Tes 2
                    </Link>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="flex items-center gap-1.5 text-xs font-medium text-gray-500 dark:text-gray-400">
                        <span>Tampilkan</span>
                        <select
                            v-model.number="perPage"
                            class="h-10 rounded-lg border border-gray-300 bg-white px-2.5 text-xs font-medium text-gray-700 focus:border-brand-300 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200"
                        >
                            <option :value="10">10</option>
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                            <option :value="100">100</option>
                        </select>
                    </div>
                    <div class="relative">
                        <Search class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-gray-400" />
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari peserta..."
                            class="h-10 rounded-lg border border-gray-300 bg-transparent py-2 pr-3.5 pl-10 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                        />
                    </div>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-success-600 px-4 py-2.5 text-xs font-medium text-white shadow-theme-xs transition hover:bg-success-700"
                        @click="exportCsv"
                    >
                        <Download class="h-4 w-4" />
                        <span>Export CSV</span>
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-800">
                    <thead class="bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase dark:bg-white/[0.02] dark:text-gray-400">
                        <tr>
                            <th class="px-5 py-3.5">No</th>
                            <th class="px-5 py-3.5">Username</th>
                            <th class="px-5 py-3.5">Nama</th>
                            <th v-if="type === 'tes1'" class="px-5 py-3.5">Benar / Salah / Kosong</th>
                            <th class="px-5 py-3.5">Skor</th>
                            <th class="px-5 py-3.5">Keterangan</th>
                            <th class="px-5 py-3.5">Tanggal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr v-for="(row, idx) in paginated" :key="idx" class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                            <td class="px-5 py-3.5 text-xs text-gray-500 tabular-nums dark:text-gray-400">{{ startItem + idx }}</td>
                            <td class="px-5 py-3.5 font-mono text-xs text-gray-600 dark:text-gray-300">{{ row.username ?? '-' }}</td>
                            <td class="px-5 py-3.5 font-medium text-gray-800 dark:text-white/90">{{ row.nama ?? '-' }}</td>
                            <td v-if="type === 'tes1'" class="px-5 py-3.5 text-gray-600 tabular-nums dark:text-gray-400">
                                {{ row.benar ?? 0 }} / {{ row.salah ?? 0 }} / {{ row.kosong ?? 0 }}
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-600 tabular-nums dark:bg-brand-500/15 dark:text-brand-400">
                                    {{ row.score ?? '-' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-gray-600 dark:text-gray-300">{{ row.keterangan ?? '-' }}</td>
                            <td class="px-5 py-3.5 text-xs text-gray-500 tabular-nums dark:text-gray-400">{{ row.tanggal ?? '-' }}</td>
                        </tr>
                        <tr v-if="!paginated.length">
                            <td :colspan="type === 'tes1' ? 7 : 6" class="px-5 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                Tidak ada data laporan.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <TablePagination
                v-model:current-page="currentPage"
                :total-pages="totalPages"
                :start-item="startItem"
                :end-item="endItem"
                :total-items="filtered.length"
                :visible-pages="visiblePages"
            />
        </div>
    </AdminLayout>
</template>
