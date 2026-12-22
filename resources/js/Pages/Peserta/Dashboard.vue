<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    CheckCircle2,
    ClipboardList,
    Clock,
    Layers,
    ShieldAlert,
    UserCheck,
    XCircle,
} from 'lucide-vue-next';
import PesertaLayout from '@/Layouts/PesertaLayout.vue';

defineProps<{
    user: {
        nama: string;
        username: string;
        statusaktif: string;
        stat_tes: string;
    };
}>();
</script>

<template>
    <Head title="Dashboard Peserta" />

    <PesertaLayout title="Dashboard Peserta">
        <div class="space-y-6">
            <!-- Hero Banner -->
            <div class="rounded-2xl bg-gradient-to-r from-brand-500 to-brand-700 p-6 text-white shadow-theme-sm sm:p-8">
                <p class="text-xs font-semibold tracking-wider text-brand-100 uppercase">Selamat Datang</p>
                <h2 class="mt-1 text-2xl font-bold sm:text-3xl">{{ user.nama }}</h2>
                <p class="mt-2 max-w-2xl text-sm text-brand-100">
                    Pastikan kamera/webcam perangkat Anda aktif, koneksi internet stabil, dan tidak berpindah tab selama ujian berlangsung.
                </p>

                <div class="mt-6 flex flex-wrap gap-3">
                    <Link
                        v-if="user.statusaktif === 'Y'"
                        href="/tes"
                        class="inline-flex items-center gap-2 rounded-lg bg-white px-4 py-2.5 text-sm font-semibold text-brand-600 shadow-theme-xs transition hover:bg-brand-50"
                    >
                        <ClipboardList class="h-4 w-4" />
                        <span>Masuk ke Halaman Tes</span>
                        <ArrowRight class="h-4 w-4" />
                    </Link>
                    <Link
                        href="/profile-p"
                        class="inline-flex items-center gap-2 rounded-lg border border-white/30 bg-white/10 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/20"
                    >
                        <UserCheck class="h-4 w-4" />
                        <span>Lengkapi / Cek Profil</span>
                    </Link>
                </div>
            </div>

            <!-- Warning if Inactive -->
            <div
                v-if="user.statusaktif === 'N'"
                class="flex items-start gap-3 rounded-2xl border border-warning-500/30 bg-warning-50 p-5 text-warning-600 dark:bg-warning-500/15 dark:text-warning-500"
            >
                <ShieldAlert class="mt-0.5 h-5 w-5 shrink-0" />
                <div>
                    <p class="font-semibold">Akun Belum Aktif</p>
                    <p class="mt-1 text-sm">Akun Anda saat ini berstatus nonaktif. Silakan hubungi admin untuk mengaktifkan akses tes.</p>
                </div>
            </div>

            <!-- TailAdmin Metric Cards -->
            <div class="grid grid-cols-3 gap-2.5 sm:gap-4 md:gap-6">
                <div class="rounded-2xl border border-gray-200 bg-white p-3 dark:border-gray-800 dark:bg-white/[0.03] sm:p-5 md:p-6">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-white/90 sm:h-12 sm:w-12">
                        <CheckCircle2 v-if="user.statusaktif === 'Y'" class="h-4.5 w-4.5 text-success-500 sm:h-6 sm:w-6" />
                        <XCircle v-else class="h-4.5 w-4.5 text-error-500 sm:h-6 sm:w-6" />
                    </div>
                    <div class="mt-3 flex flex-col gap-1.5 sm:mt-5 sm:flex-row sm:items-end sm:justify-between">
                        <div class="min-w-0">
                            <span class="block truncate text-[11px] text-gray-500 dark:text-gray-400 sm:text-sm">Status Akun</span>
                            <h4 class="mt-1 text-sm font-bold text-gray-800 dark:text-white/90 sm:mt-2 sm:text-lg">
                                {{ user.statusaktif === 'Y' ? 'Aktif' : 'Nonaktif' }}
                            </h4>
                        </div>
                        <span
                            :class="[
                                'inline-flex w-fit items-center rounded-full px-2 py-0.5 text-[10px] font-medium sm:px-2.5 sm:text-xs',
                                user.statusaktif === 'Y'
                                    ? 'bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-500'
                                    : 'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-500',
                            ]"
                        >
                            {{ user.statusaktif === 'Y' ? 'Terverifikasi' : 'Tertunda' }}
                        </span>
                    </div>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-3 dark:border-gray-800 dark:bg-white/[0.03] sm:p-5 md:p-6">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-white/90 sm:h-12 sm:w-12">
                        <Clock class="h-4.5 w-4.5 sm:h-6 sm:w-6" />
                    </div>
                    <div class="mt-3 flex flex-col gap-1.5 sm:mt-5 sm:flex-row sm:items-end sm:justify-between">
                        <div class="min-w-0">
                            <span class="block truncate text-[11px] text-gray-500 dark:text-gray-400 sm:text-sm">Status Pengerjaan</span>
                            <h4 class="mt-1 text-sm font-bold text-gray-800 dark:text-white/90 sm:mt-2 sm:text-lg">
                                {{ user.stat_tes === 'Sudah' ? 'Sudah Mengerjakan' : 'Belum Selesai' }}
                            </h4>
                        </div>
                        <span
                            :class="[
                                'inline-flex w-fit items-center rounded-full px-2 py-0.5 text-[10px] font-medium sm:px-2.5 sm:text-xs',
                                user.stat_tes === 'Sudah'
                                    ? 'bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-500'
                                    : 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400',
                            ]"
                        >
                            {{ user.stat_tes === 'Sudah' ? 'Selesai' : 'Siap' }}
                        </span>
                    </div>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-3 dark:border-gray-800 dark:bg-white/[0.03] sm:p-5 md:p-6">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-white/90 sm:h-12 sm:w-12">
                        <Layers class="h-4.5 w-4.5 sm:h-6 sm:w-6" />
                    </div>
                    <div class="mt-3 flex flex-col gap-1.5 sm:mt-5 sm:flex-row sm:items-end sm:justify-between">
                        <div class="min-w-0">
                            <span class="block truncate text-[11px] text-gray-500 dark:text-gray-400 sm:text-sm">Rangkaian Tes</span>
                            <h4 class="mt-1 text-sm font-bold text-gray-800 dark:text-white/90 sm:mt-2 sm:text-lg">
                                4 Tahap (Tes 1, 2, DISC, PAPI)
                            </h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </PesertaLayout>
</template>
