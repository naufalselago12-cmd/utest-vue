<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { AlertTriangle, BarChart3, Eye, Search, Trash2 } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ConfirmModal from '@/Components/Admin/ConfirmModal.vue';
import TablePagination from '@/Components/Admin/TablePagination.vue';
import { usePagination } from '@/composables/usePagination';

interface NilaiRow {
    id_user: number;
    username: string;
    nama: string;
    score?: string;
    keterangan?: string;
    tanggal?: string;
    tab_switches?: number;
}

const props = defineProps<{
    nilai: NilaiRow[];
}>();

const search = ref('');
const deleteTarget = ref<NilaiRow | null>(null);

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) return props.nilai;
    return props.nilai.filter(
        (n) => n.nama?.toLowerCase().includes(q) || n.username?.toLowerCase().includes(q),
    );
});

const { currentPage, perPage, totalPages, paginated, startItem, endItem, visiblePages } = usePagination(filtered, [
    search,
]);

const confirmDelete = () => {
    if (!deleteTarget.value) return;
    router.post('/hapus-hasil', { id_user: deleteTarget.value.id_user }, {
        onFinish: () => {
            deleteTarget.value = null;
        },
    });
};
</script>

<template>
    <Head title="Hasil Tes Peserta" />

    <AdminLayout title="Hasil Tes Peserta">
        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-col gap-3 border-b border-gray-200 px-5 py-4 dark:border-gray-800 sm:flex-row sm:items-center sm:justify-between">
                <div class="relative w-full sm:w-80">
                    <Search class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Cari nama atau username..."
                        class="h-10 w-full rounded-lg border border-gray-300 bg-transparent py-2 pr-3.5 pl-10 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                    />
                </div>
                <div class="flex items-center gap-3 text-xs font-medium text-gray-500 dark:text-gray-400">
                    <div class="flex items-center gap-1.5">
                        <span>Tampilkan</span>
                        <select
                            v-model.number="perPage"
                            class="h-8 rounded-lg border border-gray-300 bg-white px-2 text-xs font-medium text-gray-700 focus:border-brand-300 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200"
                        >
                            <option :value="10">10</option>
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                            <option :value="100">100</option>
                        </select>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <BarChart3 class="h-4 w-4" />
                        <span class="tabular-nums">{{ filtered.length }} hasil tes</span>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-800">
                    <thead class="bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase dark:bg-white/[0.02] dark:text-gray-400">
                        <tr>
                            <th class="px-5 py-3.5">No</th>
                            <th class="px-5 py-3.5">Username</th>
                            <th class="px-5 py-3.5">Nama</th>
                            <th class="px-5 py-3.5">Skor Tes 1</th>
                            <th class="px-5 py-3.5">Keterangan</th>
                            <th class="px-5 py-3.5">Proctoring</th>
                            <th class="px-5 py-3.5">Tanggal</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr v-for="(row, idx) in paginated" :key="row.id_user" class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                            <td class="px-5 py-3.5 text-xs text-gray-500 tabular-nums dark:text-gray-400">{{ startItem + idx }}</td>
                            <td class="px-5 py-3.5 font-mono text-xs text-gray-600 dark:text-gray-300">{{ row.username }}</td>
                            <td class="px-5 py-3.5 font-medium text-gray-800 dark:text-white/90">{{ row.nama }}</td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-600 tabular-nums dark:bg-brand-500/15 dark:text-brand-400">
                                    {{ row.score ?? '-' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-gray-600 dark:text-gray-300">{{ row.keterangan ?? '-' }}</td>
                            <td class="px-5 py-3.5">
                                <span
                                    v-if="(row.tab_switches ?? 0) > 0"
                                    class="inline-flex items-center gap-1 rounded-full bg-warning-50 px-2.5 py-0.5 text-xs font-medium text-warning-600 tabular-nums dark:bg-warning-500/15 dark:text-warning-500"
                                >
                                    <AlertTriangle class="h-3 w-3" />
                                    {{ row.tab_switches }}x pindah tab
                                </span>
                                <span v-else class="text-xs text-gray-400">Aman</span>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-gray-500 tabular-nums dark:text-gray-400">{{ row.tanggal ?? '-' }}</td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <Link
                                        :href="`/lihat-hasil-12?is=${row.id_user}`"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-medium text-brand-600 shadow-theme-xs hover:bg-brand-50 dark:border-gray-700 dark:bg-gray-800 dark:text-brand-400 dark:hover:bg-brand-500/15"
                                    >
                                        <Eye class="h-3.5 w-3.5" />
                                        <span>Detail</span>
                                    </Link>
                                    <button
                                        type="button"
                                        class="rounded-lg border border-error-200 bg-white p-1.5 text-error-600 shadow-theme-xs hover:bg-error-50 dark:border-error-500/30 dark:bg-gray-800 dark:text-error-500 dark:hover:bg-error-500/15"
                                        title="Hapus Hasil"
                                        @click="deleteTarget = row"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!paginated.length">
                            <td colspan="8" class="px-5 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                Belum ada hasil tes.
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
                unit-label="hasil tes"
            />
        </div>

        <ConfirmModal
            :open="!!deleteTarget"
            title="Hapus Hasil Tes"
            :message="`Hapus semua hasil tes milik &quot;${deleteTarget?.nama}&quot;?`"
            @cancel="deleteTarget = null"
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
