<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Camera, CheckCircle2, Printer, User, XCircle } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';

interface ModuleDetail {
    id: number;
    sort_order: number;
    code: string | null;
    name: string | null;
    duration_minutes: number;
    min_score: number | null;
    status: string;
    status_label: string;
    started_at: string | null;
    submitted_at: string | null;
    score: number | null;
    passed: boolean | null;
    summary: Record<string, any>;
}

defineProps<{
    attempt: {
        id: number;
        status: string;
        status_label: string;
        consented_at: string | null;
        started_at: string | null;
        submitted_at: string | null;
        ip_address: string | null;
        verification_photo_url: string | null;
        session: { id: number; title: string };
        participant: {
            nama: string;
            email: string;
            phone: string | null;
            tgl_lahir: string | null;
            jk: string | null;
            pendidikan: string | null;
            posisi_dilamar: string | null;
            alamat: string | null;
        };
        modules: ModuleDetail[];
    };
}>();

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

const printPage = () => {
    window.print();
};
</script>

<template>
    <Head :title="`Laporan Psikotes — ${attempt.participant.nama}`" />

    <AdminLayout :title="`Laporan Psikotes: ${attempt.participant.nama}`">
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
                <Link
                    :href="`/admin/sessions/${attempt.session.id}/results`"
                    class="inline-flex items-center gap-1.5 text-sm font-medium text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white"
                >
                    <ArrowLeft class="h-4 w-4" />
                    <span>Kembali ke Hasil Sesi</span>
                </Link>

                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-4 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200"
                    @click="printPage"
                >
                    <Printer class="h-4 w-4" />
                    <span>Cetak Laporan</span>
                </button>
            </div>

            <!-- Candidate Profile & Verification Photo -->
            <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="flex flex-col gap-6 sm:flex-row sm:items-start sm:justify-between">
                    <div class="space-y-3">
                        <div class="flex items-center gap-2">
                            <User class="h-5 w-5 text-brand-500" />
                            <span class="text-xs font-semibold uppercase tracking-wider text-brand-600 dark:text-brand-400">
                                {{ attempt.session.title }}
                            </span>
                        </div>
                        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ attempt.participant.nama }}</h1>
                        <div class="grid grid-cols-1 gap-x-8 gap-y-1.5 text-xs text-gray-600 dark:text-gray-300 sm:grid-cols-2">
                            <div><strong>Email:</strong> {{ attempt.participant.email }}</div>
                            <div><strong>Telepon:</strong> {{ attempt.participant.phone ?? '-' }}</div>
                            <div><strong>Posisi Dilamar:</strong> {{ attempt.participant.posisi_dilamar ?? '-' }}</div>
                            <div><strong>Pendidikan:</strong> {{ attempt.participant.pendidikan ?? '-' }}</div>
                            <div><strong>Tanggal Lahir:</strong> {{ attempt.participant.tgl_lahir ?? '-' }}</div>
                            <div><strong>Jenis Kelamin:</strong> {{ attempt.participant.jk ?? '-' }}</div>
                            <div><strong>Mulai Tes:</strong> {{ formatDateTime(attempt.started_at) }}</div>
                            <div><strong>Submit Tes:</strong> {{ formatDateTime(attempt.submitted_at) }}</div>
                        </div>
                    </div>

                    <div v-if="attempt.verification_photo_url" class="shrink-0">
                        <div class="mb-1 flex items-center gap-1 text-[11px] font-medium text-gray-500">
                            <Camera class="h-3.5 w-3.5" />
                            <span>Foto Verifikasi</span>
                        </div>
                        <img
                            :src="attempt.verification_photo_url"
                            alt="Foto verifikasi peserta"
                            class="h-28 w-36 rounded-xl border border-gray-200 object-cover dark:border-gray-700"
                        />
                    </div>
                </div>
            </div>

            <!-- Module Score Cards -->
            <div class="space-y-5">
                <div
                    v-for="mod in attempt.modules"
                    :key="mod.id"
                    class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-4 dark:border-gray-800">
                        <div>
                            <span class="text-xs font-semibold text-brand-600">Subtes #{{ mod.sort_order }}</span>
                            <h2 class="text-base font-bold text-gray-900 dark:text-white">{{ mod.name }}</h2>
                        </div>
                        <div class="flex items-center gap-2">
                            <span
                                v-if="mod.passed === true"
                                class="inline-flex items-center gap-1 rounded-full bg-success-50 px-3 py-1 text-xs font-semibold text-success-700"
                            >
                                <CheckCircle2 class="h-3.5 w-3.5" />
                                Lulus
                            </span>
                            <span
                                v-else-if="mod.passed === false"
                                class="inline-flex items-center gap-1 rounded-full bg-error-50 px-3 py-1 text-xs font-semibold text-error-700"
                            >
                                <XCircle class="h-3.5 w-3.5" />
                                Tidak Lulus
                            </span>
                            <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                {{ mod.status_label }}
                            </span>
                        </div>
                    </div>

                    <!-- Tes 1 Breakdown -->
                    <div v-if="mod.code === 'tes1'" class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-5">
                        <div class="rounded-xl bg-brand-50/60 p-3 dark:bg-brand-500/10">
                            <div class="text-xs text-gray-500">Skor</div>
                            <div class="mt-1 text-2xl font-bold text-brand-700 tabular-nums dark:text-brand-300">{{ mod.score ?? '-' }}</div>
                        </div>
                        <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-900/40">
                            <div class="text-xs text-gray-500">Benar</div>
                            <div class="mt-1 text-xl font-bold text-success-600 tabular-nums">{{ mod.summary.benar ?? 0 }}</div>
                        </div>
                        <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-900/40">
                            <div class="text-xs text-gray-500">Salah</div>
                            <div class="mt-1 text-xl font-bold text-error-600 tabular-nums">{{ mod.summary.salah ?? 0 }}</div>
                        </div>
                        <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-900/40">
                            <div class="text-xs text-gray-500">Kosong</div>
                            <div class="mt-1 text-xl font-bold text-gray-600 tabular-nums">{{ mod.summary.kosong ?? 0 }}</div>
                        </div>
                        <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-900/40">
                            <div class="text-xs text-gray-500">Min. Skor</div>
                            <div class="mt-1 text-xl font-bold text-gray-700 tabular-nums dark:text-gray-300">{{ mod.min_score ?? '-' }}</div>
                        </div>
                    </div>

                    <!-- Tes 2 Breakdown -->
                    <div v-else-if="mod.code === 'tes2'" class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div class="rounded-xl bg-brand-50/60 p-3 dark:bg-brand-500/10">
                            <div class="text-xs text-gray-500">Total Poin</div>
                            <div class="mt-1 text-2xl font-bold text-brand-700 tabular-nums dark:text-brand-300">{{ mod.score ?? '-' }}</div>
                        </div>
                        <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-900/40">
                            <div class="text-xs text-gray-500">Terjawab</div>
                            <div class="mt-1 text-xl font-bold text-gray-800 tabular-nums dark:text-white">{{ mod.summary.terjawab ?? 0 }}</div>
                        </div>
                        <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-900/40">
                            <div class="text-xs text-gray-500">Kosong</div>
                            <div class="mt-1 text-xl font-bold text-gray-500 tabular-nums">{{ mod.summary.kosong ?? 0 }}</div>
                        </div>
                        <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-900/40">
                            <div class="text-xs text-gray-500">Min. Skor</div>
                            <div class="mt-1 text-xl font-bold text-gray-700 tabular-nums dark:text-gray-300">{{ mod.min_score ?? '-' }}</div>
                        </div>
                    </div>

                    <!-- DISC Breakdown -->
                    <div v-else-if="mod.code === 'disc'" class="mt-4 space-y-4">
                        <div class="inline-flex items-center gap-2 rounded-xl bg-indigo-50 px-4 py-2 text-sm font-semibold text-indigo-800 dark:bg-indigo-500/15 dark:text-indigo-300">
                            Profil Dominan: {{ mod.summary.dominant_key ?? '-' }} — {{ mod.summary.dominant_name ?? '-' }}
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full text-center text-xs">
                                <thead>
                                    <tr class="border-b border-gray-200 text-gray-500 dark:border-gray-700">
                                        <th class="py-2 text-left">Dimensi</th>
                                        <th class="py-2">D (Dominance)</th>
                                        <th class="py-2">I (Influence)</th>
                                        <th class="py-2">S (Steadiness)</th>
                                        <th class="py-2">C (Conscientiousness)</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                    <tr>
                                        <td class="py-2 text-left font-semibold">Most (P)</td>
                                        <td class="py-2 tabular-nums">{{ mod.summary.most?.D ?? 0 }}</td>
                                        <td class="py-2 tabular-nums">{{ mod.summary.most?.I ?? 0 }}</td>
                                        <td class="py-2 tabular-nums">{{ mod.summary.most?.S ?? 0 }}</td>
                                        <td class="py-2 tabular-nums">{{ mod.summary.most?.C ?? 0 }}</td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 text-left font-semibold">Least (K)</td>
                                        <td class="py-2 tabular-nums">{{ mod.summary.least?.D ?? 0 }}</td>
                                        <td class="py-2 tabular-nums">{{ mod.summary.least?.I ?? 0 }}</td>
                                        <td class="py-2 tabular-nums">{{ mod.summary.least?.S ?? 0 }}</td>
                                        <td class="py-2 tabular-nums">{{ mod.summary.least?.C ?? 0 }}</td>
                                    </tr>
                                    <tr class="bg-gray-50 font-bold dark:bg-gray-900/40">
                                        <td class="py-2 text-left">Change (P - K)</td>
                                        <td class="py-2 tabular-nums">{{ mod.summary.change?.D ?? 0 }}</td>
                                        <td class="py-2 tabular-nums">{{ mod.summary.change?.I ?? 0 }}</td>
                                        <td class="py-2 tabular-nums">{{ mod.summary.change?.S ?? 0 }}</td>
                                        <td class="py-2 tabular-nums">{{ mod.summary.change?.C ?? 0 }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- PAPI Breakdown -->
                    <div v-else-if="mod.code === 'papi'" class="mt-4 space-y-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-semibold text-gray-500">Top 3 Dimensi:</span>
                            <span
                                v-for="(val, key) in (mod.summary.top_traits ?? {})"
                                :key="key"
                                class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300"
                            >
                                {{ key }}: {{ val }}
                            </span>
                        </div>

                        <div class="grid grid-cols-5 gap-2 sm:grid-cols-10">
                            <div
                                v-for="(val, key) in (mod.summary.scores ?? {})"
                                :key="key"
                                class="rounded-lg border border-gray-200 bg-gray-50 p-2 text-center dark:border-gray-700 dark:bg-gray-900/40"
                            >
                                <div class="text-[11px] font-bold text-gray-500">{{ key }}</div>
                                <div class="text-sm font-bold text-gray-900 tabular-nums dark:text-white">{{ val }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
