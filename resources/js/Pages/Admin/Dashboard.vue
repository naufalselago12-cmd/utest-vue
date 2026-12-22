<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    Award,
    BarChart3,
    ListChecks,
    Settings,
    UserCheck,
    UserX,
    Users,
} from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';

interface RecentResult {
    id_user: number;
    username: string;
    nama: string;
    score?: string;
    keterangan?: string;
    tanggal?: string;
}

const props = defineProps<{
    paktif: number;
    ptidakaktif: number;
    ptotal: number;
    lulusCount: number;
    tidakLulusCount: number;
    recentResults: RecentResult[];
}>();

const activePercent = computed(() => {
    if (!props.ptotal) return 0;
    return Math.round((props.paktif / props.ptotal) * 1000) / 10;
});

const inactivePercent = computed(() => {
    if (!props.ptotal) return 0;
    return Math.round((props.ptidakaktif / props.ptotal) * 1000) / 10;
});

const passTotal = computed(() => props.lulusCount + props.tidakLulusCount);
const passRate = computed(() => {
    if (!passTotal.value) return 0;
    return Math.round((props.lulusCount / passTotal.value) * 1000) / 10;
});

const quickActions = [
    {
        title: 'Kelola Daftar Peserta',
        description: 'Aktivasi akun dan pantau status tes peserta',
        href: '/daftar-peserta',
        icon: Users,
    },
    {
        title: 'Kelola Bank Soal Tes 1',
        description: 'Tambah, ubah, dan atur soal tes tahap 1',
        href: '/kelola-soal-12',
        icon: ListChecks,
    },
    {
        title: 'Lihat Hasil Tes Peserta',
        description: 'Evaluasi skor, proctoring, dan detail jawaban',
        href: '/hasil-tes',
        icon: BarChart3,
    },
    {
        title: 'Pengaturan Waktu & Nilai',
        description: 'Konfigurasi durasi ujian dan nilai minimum',
        href: '/pengaturan-tes',
        icon: Settings,
    },
];
</script>

<template>
    <Head title="Dashboard Admin" />

    <AdminLayout title="Dashboard Admin">
        <div class="space-y-6">
            <!-- TailAdmin Metric Cards -->
            <div class="grid grid-cols-3 gap-2.5 sm:gap-4 md:gap-6">
                <div class="rounded-2xl border border-gray-200 bg-white p-3 dark:border-gray-800 dark:bg-white/[0.03] sm:p-5 md:p-6">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-white/90 sm:h-12 sm:w-12">
                        <Users class="h-4.5 w-4.5 sm:h-6 sm:w-6" />
                    </div>
                    <div class="mt-3 flex flex-col gap-1.5 sm:mt-5 sm:flex-row sm:items-end sm:justify-between">
                        <div class="min-w-0">
                            <span class="block truncate text-[11px] text-gray-500 dark:text-gray-400 sm:text-sm">Total Peserta</span>
                            <h4 class="mt-1 text-lg font-bold text-gray-800 tabular-nums dark:text-white/90 sm:mt-2 sm:text-2xl">
                                {{ ptotal.toLocaleString('id-ID') }}
                            </h4>
                        </div>
                        <span class="inline-flex w-fit items-center gap-1 rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-medium text-brand-600 dark:bg-brand-500/15 dark:text-brand-400 sm:px-2.5 sm:text-xs">
                            100%
                        </span>
                    </div>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-3 dark:border-gray-800 dark:bg-white/[0.03] sm:p-5 md:p-6">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-white/90 sm:h-12 sm:w-12">
                        <UserCheck class="h-4.5 w-4.5 sm:h-6 sm:w-6" />
                    </div>
                    <div class="mt-3 flex flex-col gap-1.5 sm:mt-5 sm:flex-row sm:items-end sm:justify-between">
                        <div class="min-w-0">
                            <span class="block truncate text-[11px] text-gray-500 dark:text-gray-400 sm:text-sm">Peserta Aktif</span>
                            <h4 class="mt-1 text-lg font-bold text-gray-800 tabular-nums dark:text-white/90 sm:mt-2 sm:text-2xl">
                                {{ paktif.toLocaleString('id-ID') }}
                            </h4>
                        </div>
                        <span class="inline-flex w-fit items-center gap-1 rounded-full bg-success-50 px-2 py-0.5 text-[10px] font-medium text-success-600 dark:bg-success-500/15 dark:text-success-500 sm:px-2.5 sm:text-xs">
                            {{ activePercent }}%
                        </span>
                    </div>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-3 dark:border-gray-800 dark:bg-white/[0.03] sm:p-5 md:p-6">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-white/90 sm:h-12 sm:w-12">
                        <UserX class="h-4.5 w-4.5 sm:h-6 sm:w-6" />
                    </div>
                    <div class="mt-3 flex flex-col gap-1.5 sm:mt-5 sm:flex-row sm:items-end sm:justify-between">
                        <div class="min-w-0">
                            <span class="block truncate text-[11px] text-gray-500 dark:text-gray-400 sm:text-sm">Peserta Nonaktif</span>
                            <h4 class="mt-1 text-lg font-bold text-gray-800 tabular-nums dark:text-white/90 sm:mt-2 sm:text-2xl">
                                {{ ptidakaktif.toLocaleString('id-ID') }}
                            </h4>
                        </div>
                        <span class="inline-flex w-fit items-center gap-1 rounded-full bg-error-50 px-2 py-0.5 text-[10px] font-medium text-error-600 dark:bg-error-500/15 dark:text-error-500 sm:px-2.5 sm:text-xs">
                            {{ inactivePercent }}%
                        </span>
                    </div>
                </div>
            </div>

            <!-- Analytics + Quick Access -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <!-- Recent Results + Pass Rate -->
                <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] lg:col-span-7">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 px-6 py-4 dark:border-gray-800">
                        <div>
                            <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Hasil Tes Terbaru</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">5 peserta terakhir yang menyelesaikan ujian.</p>
                        </div>
                        <div class="flex items-center gap-2 rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                            <Award class="h-3.5 w-3.5 text-brand-500" />
                            <span class="tabular-nums">Kelulusan {{ passRate }}% ({{ lulusCount }}/{{ passTotal }})</span>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-800">
                            <thead class="bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase dark:bg-white/[0.02] dark:text-gray-400">
                                <tr>
                                    <th class="px-5 py-3">Nama</th>
                                    <th class="px-5 py-3">Skor</th>
                                    <th class="px-5 py-3">Keterangan</th>
                                    <th class="px-5 py-3 text-right">Tanggal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <tr v-for="r in recentResults" :key="r.id_user" class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                                    <td class="px-5 py-3">
                                        <Link :href="`/lihat-hasil-12?is=${r.id_user}`" class="font-medium text-gray-800 hover:text-brand-600 dark:text-white/90 dark:hover:text-brand-400">
                                            {{ r.nama }}
                                        </Link>
                                    </td>
                                    <td class="px-5 py-3 font-semibold text-brand-600 tabular-nums dark:text-brand-400">
                                        {{ r.score ?? '-' }}
                                    </td>
                                    <td class="px-5 py-3">
                                        <span
                                            :class="[
                                                'inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium',
                                                r.keterangan === 'Lulus'
                                                    ? 'bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-500'
                                                    : 'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-500',
                                            ]"
                                        >
                                            {{ r.keterangan ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3 text-right text-xs text-gray-500 tabular-nums dark:text-gray-400">
                                        {{ r.tanggal ?? '-' }}
                                    </td>
                                </tr>
                                <tr v-if="!recentResults.length">
                                    <td colspan="4" class="px-5 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                                        Belum ada hasil tes terbaru.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Quick Access Card -->
                <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] lg:col-span-5">
                    <div class="border-b border-gray-200 px-6 py-4 dark:border-gray-800">
                        <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Akses Cepat</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Navigasi langsung ke modul yang paling sering digunakan.</p>
                    </div>

                    <div class="divide-y divide-gray-100 p-3 dark:divide-gray-800">
                        <Link
                            v-for="item in quickActions"
                            :key="item.href"
                            :href="item.href"
                            class="group flex items-center justify-between gap-3 rounded-xl p-3 transition hover:bg-gray-50 dark:hover:bg-white/[0.03]"
                        >
                            <div class="flex items-center gap-3.5">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gray-100 text-gray-700 group-hover:bg-brand-50 group-hover:text-brand-500 dark:bg-gray-800 dark:text-gray-300 dark:group-hover:bg-brand-500/15 dark:group-hover:text-brand-400">
                                    <component :is="item.icon" class="h-5 w-5" />
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-800 group-hover:text-brand-600 dark:text-white/90 dark:group-hover:text-brand-400">
                                        {{ item.title }}
                                    </p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ item.description }}</p>
                                </div>
                            </div>
                            <ArrowRight class="h-4 w-4 shrink-0 text-gray-400 transition-transform group-hover:translate-x-0.5 group-hover:text-brand-500" />
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
