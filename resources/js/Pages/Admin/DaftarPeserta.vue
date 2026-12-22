<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Search, Trash2, UserCheck, Users, UserX } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ConfirmModal from '@/Components/Admin/ConfirmModal.vue';
import TablePagination from '@/Components/Admin/TablePagination.vue';
import { usePagination } from '@/composables/usePagination';

interface PesertaRow {
    id_user: number;
    username: string;
    nama: string;
    jk: string | null;
    email: string | null;
    telp: string | null;
    statusaktif: string;
    stat_tes: string | null;
}

const props = defineProps<{
    users: PesertaRow[];
}>();

const search = ref('');
const statusFilter = ref<'all' | 'active' | 'inactive'>('all');
const selectedIds = ref<number[]>([]);
const deleteTarget = ref<PesertaRow | null>(null);

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    return props.users.filter((u) => {
        if (statusFilter.value === 'active' && u.statusaktif !== 'Y') return false;
        if (statusFilter.value === 'inactive' && u.statusaktif === 'Y') return false;
        if (!q) return true;
        return (
            u.nama.toLowerCase().includes(q) ||
            u.username.toLowerCase().includes(q) ||
            (u.email ?? '').toLowerCase().includes(q)
        );
    });
});

const { currentPage, perPage, totalPages, paginated, startItem, endItem, visiblePages } = usePagination(filtered, [
    search,
    statusFilter,
]);

watch(paginated, () => {
    selectedIds.value = [];
});

const allPageSelected = computed(
    () => paginated.value.length > 0 && paginated.value.every((u) => selectedIds.value.includes(u.id_user)),
);

const toggleSelectAll = () => {
    if (allPageSelected.value) {
        selectedIds.value = [];
    } else {
        selectedIds.value = paginated.value.map((u) => u.id_user);
    }
};

const initials = (nama: string) => {
    const parts = (nama || '').trim().split(/\s+/);
    if (!parts[0]) return 'P';
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return (parts[0][0] + parts[1][0]).toUpperCase();
};

const toggleStatus = (user: PesertaRow) => {
    const target = user.statusaktif === 'Y' ? 'Tidak Aktif' : 'Aktif';
    router.post('/act_activation', { id_user: user.id_user, statusaktif: target });
};

const bulkSetStatus = (status: 'Y' | 'N') => {
    if (!selectedIds.value.length) return;
    router.post('/bulk-activation', { ids: selectedIds.value, status }, {
        onSuccess: () => {
            selectedIds.value = [];
        },
    });
};

const confirmDelete = () => {
    if (!deleteTarget.value) return;
    router.post('/hapus-peserta', { id_user: deleteTarget.value.id_user }, {
        onFinish: () => {
            deleteTarget.value = null;
        },
    });
};
</script>

<template>
    <Head title="Daftar Peserta" />

    <AdminLayout title="Daftar Peserta">
        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <!-- Toolbar -->
            <div class="flex flex-col gap-3 border-b border-gray-200 px-5 py-4 dark:border-gray-800 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap items-center gap-3">
                    <div class="relative w-full sm:w-72">
                        <Search class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-gray-400" />
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari nama, username, email..."
                            class="h-10 w-full rounded-lg border border-gray-300 bg-transparent py-2 pr-3.5 pl-10 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                        />
                    </div>

                    <div class="inline-flex rounded-lg bg-gray-100 p-1 text-xs font-medium dark:bg-gray-800">
                        <button
                            type="button"
                            :class="[
                                'rounded-md px-3 py-1.5 transition',
                                statusFilter === 'all'
                                    ? 'bg-white text-gray-900 shadow-theme-xs dark:bg-gray-900 dark:text-white'
                                    : 'text-gray-500 hover:text-gray-700 dark:text-gray-400',
                            ]"
                            @click="statusFilter = 'all'"
                        >
                            Semua
                        </button>
                        <button
                            type="button"
                            :class="[
                                'rounded-md px-3 py-1.5 transition',
                                statusFilter === 'active'
                                    ? 'bg-white text-success-600 shadow-theme-xs dark:bg-gray-900 dark:text-success-500'
                                    : 'text-gray-500 hover:text-gray-700 dark:text-gray-400',
                            ]"
                            @click="statusFilter = 'active'"
                        >
                            Aktif
                        </button>
                        <button
                            type="button"
                            :class="[
                                'rounded-md px-3 py-1.5 transition',
                                statusFilter === 'inactive'
                                    ? 'bg-white text-error-600 shadow-theme-xs dark:bg-gray-900 dark:text-error-500'
                                    : 'text-gray-500 hover:text-gray-700 dark:text-gray-400',
                            ]"
                            @click="statusFilter = 'inactive'"
                        >
                            Nonaktif
                        </button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 text-xs font-medium text-gray-500 dark:text-gray-400">
                    <div v-if="selectedIds.length" class="flex items-center gap-2">
                        <span class="font-semibold text-brand-600 dark:text-brand-400">{{ selectedIds.length }} dipilih</span>
                        <button
                            type="button"
                            class="rounded-lg bg-success-600 px-2.5 py-1.5 text-xs font-medium text-white hover:bg-success-700"
                            @click="bulkSetStatus('Y')"
                        >
                            Aktifkan
                        </button>
                        <button
                            type="button"
                            class="rounded-lg bg-warning-600 px-2.5 py-1.5 text-xs font-medium text-white hover:bg-warning-500"
                            @click="bulkSetStatus('N')"
                        >
                            Nonaktifkan
                        </button>
                    </div>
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
                        <Users class="h-4 w-4" />
                        <span class="tabular-nums">{{ filtered.length }} / {{ users.length }} peserta</span>
                    </div>
                </div>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-800">
                    <thead class="bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase dark:bg-white/[0.02] dark:text-gray-400">
                        <tr>
                            <th class="w-10 px-4 py-3.5">
                                <input
                                    type="checkbox"
                                    :checked="allPageSelected"
                                    class="h-4 w-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500"
                                    @change="toggleSelectAll"
                                />
                            </th>
                            <th class="px-5 py-3.5">No</th>
                            <th class="px-5 py-3.5">Peserta</th>
                            <th class="px-5 py-3.5">Username</th>
                            <th class="px-5 py-3.5">Jenis Kelamin</th>
                            <th class="px-5 py-3.5">Status Tes</th>
                            <th class="px-5 py-3.5">Status Akun</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr v-for="(u, idx) in paginated" :key="u.id_user" class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                            <td class="px-4 py-3.5">
                                <input
                                    v-model="selectedIds"
                                    type="checkbox"
                                    :value="u.id_user"
                                    class="h-4 w-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500"
                                />
                            </td>
                            <td class="px-5 py-3.5 text-xs text-gray-500 tabular-nums dark:text-gray-400">{{ startItem + idx }}</td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-semibold text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                                        {{ initials(u.nama) }}
                                    </div>
                                    <div>
                                        <p class="font-medium text-gray-800 dark:text-white/90">{{ u.nama }}</p>
                                        <p v-if="u.email" class="text-xs text-gray-500 dark:text-gray-400">{{ u.email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs text-gray-600 dark:text-gray-300">{{ u.username }}</td>
                            <td class="px-5 py-3.5 text-gray-600 dark:text-gray-400">{{ u.jk || '-' }}</td>
                            <td class="px-5 py-3.5">
                                <span
                                    :class="[
                                        'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium',
                                        u.stat_tes === 'Sudah'
                                            ? 'bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-500'
                                            : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400',
                                    ]"
                                >
                                    {{ u.stat_tes === 'Sudah' ? 'Sudah' : 'Belum' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <span
                                    :class="[
                                        'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium',
                                        u.statusaktif === 'Y'
                                            ? 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400'
                                            : 'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-500',
                                    ]"
                                >
                                    {{ u.statusaktif === 'Y' ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700"
                                        @click="toggleStatus(u)"
                                    >
                                        <UserX v-if="u.statusaktif === 'Y'" class="h-3.5 w-3.5 text-warning-500" />
                                        <UserCheck v-else class="h-3.5 w-3.5 text-success-500" />
                                        <span>{{ u.statusaktif === 'Y' ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                                    </button>
                                    <button
                                        type="button"
                                        class="rounded-lg border border-error-200 bg-white p-1.5 text-error-600 shadow-theme-xs hover:bg-error-50 dark:border-error-500/30 dark:bg-gray-800 dark:text-error-500 dark:hover:bg-error-500/15"
                                        title="Hapus Peserta"
                                        @click="deleteTarget = u"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!paginated.length">
                            <td colspan="8" class="px-5 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                Tidak ada peserta ditemukan.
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
                unit-label="peserta"
            />
        </div>

        <ConfirmModal
            :open="!!deleteTarget"
            title="Hapus Peserta"
            :message="`Apakah Anda yakin ingin menghapus peserta &quot;${deleteTarget?.nama}&quot;?`"
            @cancel="deleteTarget = null"
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
