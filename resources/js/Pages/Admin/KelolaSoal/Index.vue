<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Eye, Pencil, Plus, Search, Trash2 } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ConfirmModal from '@/Components/Admin/ConfirmModal.vue';
import { htmlToPlainText } from '@/utils/html';

interface SoalRow {
    id_soal: number;
    soal: string;
    aktif: string;
    tanggal?: string;
    knc_jawaban?: string;
}

const props = defineProps<{
    sPage: number;
    soal: SoalRow[];
}>();

const search = ref('');
const deleteTarget = ref<SoalRow | null>(null);

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) return props.soal;
    return props.soal.filter((item) => item.soal.toLowerCase().includes(q));
});

const toggleStatus = (row: SoalRow) => {
    router.post(`/soal_activation?s=${props.sPage}`, {
        id_soal: row.id_soal,
        statusaktif: row.aktif === 'Y' ? 'Tidak Aktif' : 'Aktif',
    });
};

const confirmDelete = () => {
    if (!deleteTarget.value) return;
    router.post(`/hapus-soal?s=${props.sPage}`, { id_soal: deleteTarget.value.id_soal }, {
        onFinish: () => {
            deleteTarget.value = null;
        },
    });
};
</script>

<template>
    <Head :title="`Kelola Soal Tes ${sPage}`" />

    <AdminLayout :title="`Kelola Soal Tes ${sPage}`">
        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-col gap-3 border-b border-gray-200 px-5 py-4 dark:border-gray-800 sm:flex-row sm:items-center sm:justify-between">
                <div class="relative w-full sm:w-80">
                    <Search class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Cari pertanyaan..."
                        class="h-10 w-full rounded-lg border border-gray-300 bg-transparent py-2 pr-3.5 pl-10 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                    />
                </div>

                <Link
                    :href="`/tambah-soal?s=${sPage}`"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600"
                >
                    <Plus class="h-4 w-4" />
                    <span>Tambah Soal</span>
                </Link>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-800">
                    <thead class="bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase dark:bg-white/[0.02] dark:text-gray-400">
                        <tr>
                            <th class="px-5 py-3.5">No</th>
                            <th class="px-5 py-3.5">Pertanyaan</th>
                            <th v-if="sPage === 1" class="px-5 py-3.5">Kunci</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr v-for="(row, idx) in filtered" :key="row.id_soal" class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                            <td class="px-5 py-3.5 text-xs text-gray-500 tabular-nums dark:text-gray-400">{{ idx + 1 }}</td>
                            <td class="max-w-lg px-5 py-3.5 text-gray-800 dark:text-white/90">
                                <div class="line-clamp-2">{{ htmlToPlainText(row.soal) }}</div>
                            </td>
                            <td v-if="sPage === 1" class="px-5 py-3.5">
                                <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-brand-50 text-xs font-semibold text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                                    {{ row.knc_jawaban }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <button
                                    type="button"
                                    :class="[
                                        'rounded-full px-2.5 py-0.5 text-xs font-medium transition',
                                        row.aktif === 'Y'
                                            ? 'bg-success-50 text-success-600 hover:bg-success-100 dark:bg-success-500/15 dark:text-success-500'
                                            : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-400',
                                    ]"
                                    @click="toggleStatus(row)"
                                >
                                    {{ row.aktif === 'Y' ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <Link
                                        :href="`/detail-soal?s=${sPage}&i=${row.id_soal}`"
                                        class="rounded-lg border border-gray-200 bg-white p-1.5 text-gray-600 shadow-theme-xs hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700"
                                        title="Detail"
                                    >
                                        <Eye class="h-3.5 w-3.5" />
                                    </Link>
                                    <Link
                                        :href="`/edit-soal?s=${sPage}&i=${row.id_soal}`"
                                        class="rounded-lg border border-gray-200 bg-white p-1.5 text-brand-600 shadow-theme-xs hover:bg-brand-50 dark:border-gray-700 dark:bg-gray-800 dark:text-brand-400 dark:hover:bg-brand-500/15"
                                        title="Edit"
                                    >
                                        <Pencil class="h-3.5 w-3.5" />
                                    </Link>
                                    <button
                                        type="button"
                                        class="rounded-lg border border-error-200 bg-white p-1.5 text-error-600 shadow-theme-xs hover:bg-error-50 dark:border-error-500/30 dark:bg-gray-800 dark:text-error-500 dark:hover:bg-error-500/15"
                                        title="Hapus"
                                        @click="deleteTarget = row"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!filtered.length">
                            <td :colspan="sPage === 1 ? 5 : 4" class="px-5 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                Belum ada soal.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <ConfirmModal
            :open="!!deleteTarget"
            title="Hapus Soal"
            message="Apakah Anda yakin ingin menghapus soal ini?"
            @cancel="deleteTarget = null"
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
