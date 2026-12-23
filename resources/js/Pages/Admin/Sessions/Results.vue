<script setup lang="ts">
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    BarChart3,
    CheckCircle2,
    Clock,
    Download,
    Eye,
    Search,
    Users,
} from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';

interface ModuleColumn {
    id: number;
    code: string | null;
    name: string | null;
    sort_order: number;
}

interface ModuleCell {
    status: string;
    status_label: string;
    score: number | null;
    passed: boolean | null;
    display: string;
}

interface AttemptRow {
    id: number;
    status: string;
    status_label: string;
    started_at: string | null;
    submitted_at: string | null;
    participant: {
        nama: string;
        email: string;
        phone: string | null;
        posisi_dilamar: string | null;
    };
    modules: Record<number, ModuleCell | null>;
}

interface PaginatedAttempts {
    data: AttemptRow[];
    current_page: number;
    last_page: number;
    total: number;
    links: Array<{ url: string | null; label: string; active: boolean }>;
}

const props = defineProps<{
    session: {
        id: number;
        title: string;
        status_label: string;
        access_method_label: string;
    };
    modules: ModuleColumn[];
    attempts: PaginatedAttempts;
    stats: {
        total: number;
        scored: number;
        in_progress: number;
        onboarding: number;
    };
    filters: {
        search: string;
        status: string;
    };
}>();

const search = ref(props.filters.search);
const status = ref(props.filters.status);
let debounceTimer: ReturnType<typeof setTimeout> | null = null;

const applyFilters = () => {
    router.get(
        `/admin/sessions/${props.session.id}/results`,
        {
            search: search.value || undefined,
            status: status.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

watch(status, applyFilters);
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

const statusBadgeClass = (value: string): string => {
    switch (value) {
        case 'scored':
        case 'submitted':
            return 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400';
        case 'in_progress':
            return 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400';
        case 'expired':
            return 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400';
        default:
            return 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300';
    }
};
</script>

<template>
    <Head :title="`Hasil Sesi — ${session.title}`" />

    <AdminLayout :title="`Hasil Sesi: ${session.title}`">
        <div class="space-y-6">
            <!-- Top Bar -->
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <Link
                    :href="`/admin/sessions/${session.id}`"
                    class="inline-flex items-center gap-1.5 text-sm font-medium text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white"
                >
                    <ArrowLeft class="h-4 w-4" />
                    <span>Kembali ke Detail Sesi</span>
                </Link>

                <a
                    :href="`/admin/sessions/${session.id}/results/export`"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-brand-500 px-4 py-2 text-xs font-medium text-white hover:bg-brand-600"
                >
                    <Download class="h-4 w-4" />
                    <span>Export CSV Hasil Sesi</span>
                </a>
            </div>

            <!-- Metrics -->
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 sm:gap-5">
                <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
                    <div class="flex items-center justify-between text-xs text-gray-500">
                        <span>Total Peserta</span>
                        <Users class="h-4 w-4 text-gray-400" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-gray-800 tabular-nums dark:text-white/90">{{ stats.total }}</p>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
                    <div class="flex items-center justify-between text-xs text-gray-500">
                        <span>Selesai &amp; Dinilai</span>
                        <CheckCircle2 class="h-4 w-4 text-success-500" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-success-600 tabular-nums dark:text-success-400">{{ stats.scored }}</p>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
                    <div class="flex items-center justify-between text-xs text-gray-500">
                        <span>Sedang Mengerjakan</span>
                        <Clock class="h-4 w-4 text-brand-500" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-brand-600 tabular-nums dark:text-brand-400">{{ stats.in_progress }}</p>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
                    <div class="flex items-center justify-between text-xs text-gray-500">
                        <span>Tahap Onboarding</span>
                        <BarChart3 class="h-4 w-4 text-gray-400" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-gray-700 tabular-nums dark:text-gray-300">{{ stats.onboarding }}</p>
                </div>
            </div>

            <!-- Table Card -->
            <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="grid grid-cols-1 gap-3 border-b border-gray-100 p-4 dark:border-gray-800 sm:grid-cols-3">
                    <div class="relative sm:col-span-2">
                        <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400" />
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari nama, email, atau posisi dilamar..."
                            class="h-10 w-full rounded-lg border border-gray-300 bg-transparent pr-3 pl-9 text-sm text-gray-800 focus:border-brand-300 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                        />
                    </div>
                    <select
                        v-model="status"
                        class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-700 focus:border-brand-300 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                    >
                        <option value="">Semua Status</option>
                        <option value="scored">Dinilai</option>
                        <option value="in_progress">Sedang Mengerjakan</option>
                        <option value="consented">Menyetujui Aturan</option>
                        <option value="profile_completed">Profil Lengkap</option>
                        <option value="verified">Terverifikasi</option>
                    </select>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                        <thead class="bg-gray-50 dark:bg-gray-900/50">
                            <tr>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Peserta</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Status</th>
                                <th
                                    v-for="mod in modules"
                                    :key="mod.id"
                                    class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500"
                                >
                                    {{ mod.code?.toUpperCase() }}
                                </th>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Submit</th>
                                <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-gray-500">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr v-if="attempts.data.length === 0">
                                <td :colspan="4 + modules.length" class="px-5 py-12 text-center text-sm text-gray-500">
                                    Belum ada peserta yang masuk ke sesi ini.
                                </td>
                            </tr>
                            <tr v-for="row in attempts.data" :key="row.id" class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                                <td class="px-5 py-3.5">
                                    <div class="text-sm font-semibold text-gray-800 dark:text-white/90">{{ row.participant.nama }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ row.participant.email }}
                                        <span v-if="row.participant.posisi_dilamar"> • {{ row.participant.posisi_dilamar }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium" :class="statusBadgeClass(row.status)">
                                        {{ row.status_label }}
                                    </span>
                                </td>
                                <td v-for="mod in modules" :key="mod.id" class="px-4 py-3.5 text-xs">
                                    <template v-if="row.modules[mod.id]">
                                        <span
                                            class="font-semibold"
                                            :class="row.modules[mod.id]?.passed === true
                                                ? 'text-success-600 dark:text-success-400'
                                                : row.modules[mod.id]?.passed === false
                                                    ? 'text-error-600 dark:text-error-400'
                                                    : 'text-gray-700 dark:text-gray-300'"
                                        >
                                            {{ row.modules[mod.id]?.display }}
                                        </span>
                                    </template>
                                    <span v-else class="text-gray-400">-</span>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-gray-500 dark:text-gray-400">
                                    {{ formatDateTime(row.submitted_at) }}
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <Link
                                        :href="`/admin/attempts/${row.id}`"
                                        class="inline-flex items-center gap-1 rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
                                    >
                                        <Eye class="h-3.5 w-3.5" />
                                        <span>Laporan</span>
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
