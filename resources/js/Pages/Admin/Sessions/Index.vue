<script setup lang="ts">
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    CalendarClock,
    CheckCircle2,
    Eye,
    KeyRound,
    Layers,
    Mail,
    Pencil,
    Plus,
    Search,
    Trash2,
    Users,
} from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ConfirmModal from '@/Components/Admin/ConfirmModal.vue';

interface SessionRow {
    id: number;
    title: string;
    description: string | null;
    access_method: 'invitation' | 'code';
    access_method_label: string;
    access_code: string | null;
    quota: number | null;
    starts_at: string | null;
    ends_at: string | null;
    status: 'draft' | 'scheduled' | 'active' | 'closed';
    status_label: string;
    session_modules_count: number;
    invitations_count: number;
    attempts_count: number;
}

interface PaginatedSessions {
    data: SessionRow[];
    current_page: number;
    last_page: number;
    total: number;
    links: Array<{ url: string | null; label: string; active: boolean }>;
}

const props = defineProps<{
    sessions: PaginatedSessions;
    stats: {
        total: number;
        active: number;
        scheduled: number;
        draft: number;
        closed: number;
    };
    filters: {
        search: string;
        status: string;
    };
}>();

const search = ref(props.filters.search);
const status = ref(props.filters.status);
const deleteTarget = ref<SessionRow | null>(null);

let debounceTimer: ReturnType<typeof setTimeout> | null = null;

const applyFilters = () => {
    router.get(
        '/admin/sessions',
        {
            search: search.value || undefined,
            status: status.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

watch(status, () => {
    applyFilters();
});

watch(search, () => {
    if (debounceTimer) clearTimeout(debounceTimer);
    debounceTimer = setTimeout(applyFilters, 300);
});

const formatDateTime = (iso: string | null): string => {
    if (!iso) return '-';
    return new Date(iso).toLocaleString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const statusBadgeClass = (value: SessionRow['status']): string => {
    switch (value) {
        case 'active':
            return 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400';
        case 'scheduled':
            return 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400';
        case 'closed':
            return 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400';
        default:
            return 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400';
    }
};

const confirmDelete = () => {
    if (!deleteTarget.value) return;
    router.delete(`/admin/sessions/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleteTarget.value = null;
        },
    });
};
</script>

<template>
    <Head title="Sesi Kode Akses" />

    <AdminLayout title="Sesi Kode Akses">
        <div class="space-y-6">
            <!-- Metric Summary Cards -->
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 sm:gap-5">
                <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03] sm:p-5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Sesi</span>
                        <CalendarClock class="h-4 w-4 text-gray-400" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-gray-800 tabular-nums dark:text-white/90">{{ stats.total }}</p>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03] sm:p-5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Aktif</span>
                        <CheckCircle2 class="h-4 w-4 text-success-500" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-success-600 tabular-nums dark:text-success-400">{{ stats.active }}</p>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03] sm:p-5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Terjadwal</span>
                        <CalendarClock class="h-4 w-4 text-brand-500" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-brand-600 tabular-nums dark:text-brand-400">{{ stats.scheduled }}</p>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03] sm:p-5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Draft / Ditutup</span>
                        <Layers class="h-4 w-4 text-gray-400" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-gray-700 tabular-nums dark:text-gray-300">
                        {{ stats.draft }} <span class="text-sm font-normal text-gray-400">/ {{ stats.closed }}</span>
                    </p>
                </div>
            </div>

            <!-- Main Table Card -->
            <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="flex flex-col gap-3 border-b border-gray-200 p-5 dark:border-gray-800 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-gray-800 dark:text-white/90">Daftar Sesi Kode Akses (Massal)</h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Kelola sesi psikotes massal dengan kode akses, kuota peserta, jadwal, dan paket tes.</p>
                    </div>
                    <Link
                        href="/admin/sessions/create"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600"
                    >
                        <Plus class="h-4 w-4" />
                        <span>Buat Sesi Baru</span>
                    </Link>
                </div>

                <!-- Filters -->
                <div class="grid grid-cols-1 gap-3 border-b border-gray-100 p-4 dark:border-gray-800 sm:grid-cols-3">
                    <div class="relative sm:col-span-2">
                        <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400" />
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari judul atau kode sesi..."
                            class="h-10 w-full rounded-lg border border-gray-300 bg-transparent pr-3 pl-9 text-sm text-gray-800 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                        />
                    </div>
                    <select
                        v-model="status"
                        class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-700 focus:border-brand-300 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                    >
                        <option value="">Semua Status</option>
                        <option value="draft">Draft</option>
                        <option value="scheduled">Terjadwal</option>
                        <option value="active">Aktif</option>
                        <option value="closed">Ditutup</option>
                    </select>
                </div>

                <!-- Table -->
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                        <thead class="bg-gray-50 dark:bg-gray-900/50">
                            <tr>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Sesi</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Metode Akses</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Jadwal</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Paket &amp; Peserta</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Status</th>
                                <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr v-if="sessions.data.length === 0">
                                <td colspan="6" class="px-5 py-12 text-center text-sm text-gray-500 dark:text-gray-400">
                                    Belum ada sesi psikotes yang cocok dengan filter.
                                </td>
                            </tr>
                            <tr
                                v-for="item in sessions.data"
                                :key="item.id"
                                class="transition hover:bg-gray-50/70 dark:hover:bg-white/[0.02]"
                            >
                                <td class="px-5 py-4">
                                    <Link
                                        :href="`/admin/sessions/${item.id}`"
                                        class="font-semibold text-gray-800 hover:text-brand-600 dark:text-white/90 dark:hover:text-brand-400"
                                    >
                                        {{ item.title }}
                                    </Link>
                                    <p v-if="item.description" class="mt-0.5 line-clamp-1 text-xs text-gray-500 dark:text-gray-400">
                                        {{ item.description }}
                                    </p>
                                </td>
                                <td class="px-5 py-4 text-sm">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium"
                                        :class="item.access_method === 'invitation'
                                            ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300'
                                            : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300'"
                                    >
                                        <Mail v-if="item.access_method === 'invitation'" class="h-3 w-3" />
                                        <KeyRound v-else class="h-3 w-3" />
                                        {{ item.access_method_label }}
                                    </span>
                                    <p v-if="item.access_code" class="mt-1 font-mono text-xs text-gray-600 dark:text-gray-400">
                                        {{ item.access_code }}
                                    </p>
                                </td>
                                <td class="px-5 py-4 text-xs text-gray-600 dark:text-gray-300">
                                    <div>Mulai: {{ formatDateTime(item.starts_at) }}</div>
                                    <div class="mt-0.5 text-gray-400">Selesai: {{ formatDateTime(item.ends_at) }}</div>
                                </td>
                                <td class="px-5 py-4 text-xs text-gray-600 dark:text-gray-300">
                                    <div class="flex items-center gap-1.5">
                                        <Layers class="h-3.5 w-3.5 text-gray-400" />
                                        <span>{{ item.session_modules_count }} modul</span>
                                    </div>
                                    <div class="mt-1 flex items-center gap-1.5">
                                        <Users class="h-3.5 w-3.5 text-gray-400" />
                                        <span v-if="item.access_method === 'code'">
                                            {{ item.attempts_count }} / {{ item.quota ?? '∞' }} kuota
                                        </span>
                                        <span v-else>
                                            {{ item.attempts_count }} peserta ({{ item.invitations_count }} undangan)
                                        </span>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium" :class="statusBadgeClass(item.status)">
                                        {{ item.status_label }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <Link
                                            :href="`/admin/sessions/${item.id}`"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
                                            title="Detail Sesi"
                                        >
                                            <Eye class="h-4 w-4" />
                                        </Link>
                                        <Link
                                            :href="`/admin/sessions/${item.id}/edit`"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
                                            title="Edit Sesi"
                                        >
                                            <Pencil class="h-4 w-4" />
                                        </Link>
                                        <button
                                            type="button"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 text-error-600 hover:bg-error-50 dark:border-gray-700 dark:text-error-400 dark:hover:bg-error-500/15"
                                            title="Hapus Sesi"
                                            @click="deleteTarget = item"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div
                    v-if="sessions.last_page > 1"
                    class="flex flex-wrap items-center justify-between gap-2 border-t border-gray-200 px-5 py-3 dark:border-gray-800"
                >
                    <span class="text-xs text-gray-500 dark:text-gray-400">
                        Total {{ sessions.total }} sesi
                    </span>
                    <div class="flex items-center gap-1">
                        <template v-for="(link, idx) in sessions.links" :key="idx">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                class="rounded-lg px-3 py-1.5 text-xs font-medium transition"
                                :class="link.active
                                    ? 'bg-brand-500 text-white'
                                    : 'border border-gray-200 text-gray-600 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800'"
                                v-html="link.label"
                            />
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <ConfirmModal
            :open="deleteTarget !== null"
            title="Hapus Sesi Psikotes?"
            :message="`Sesi '${deleteTarget?.title ?? ''}' akan dihapus permanen. Sesi yang sudah memiliki peserta tidak dapat dihapus.`"
            confirm-text="Ya, Hapus"
            variant="danger"
            @cancel="deleteTarget = null"
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
