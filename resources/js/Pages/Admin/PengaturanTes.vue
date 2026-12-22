<script setup lang="ts">
import { computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { CheckCircle2, Clock, Loader2, Save, Settings } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import type { SharedPageProps } from '@/types';

const props = defineProps<{
    pengaturan: {
        nama_tes?: string;
        nilai_min?: number | string;
        peraturan?: string;
        waktu_12?: number | string;
        waktu_2?: number | string;
        waktu_3?: number | string;
        waktu_4?: number | string;
    } | null;
}>();

const page = usePage<SharedPageProps>();
const saved = computed(() => page.props.flash?.success === 'update');

const form = useForm({
    nama_tes: props.pengaturan?.nama_tes ?? '',
    nilai_minimum: String(props.pengaturan?.nilai_min ?? 60),
    peraturan: props.pengaturan?.peraturan ?? '',
    waktu_12: String(props.pengaturan?.waktu_12 ?? 30),
    waktu_2: String(props.pengaturan?.waktu_2 ?? 30),
    waktu_3: String(props.pengaturan?.waktu_3 ?? 20),
    waktu_4: String(props.pengaturan?.waktu_4 ?? 20),
});

const submit = () => {
    form.post('/save-tes');
};
</script>

<template>
    <Head title="Pengaturan Tes" />

    <AdminLayout title="Pengaturan Tes">
        <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex items-center gap-3 border-b border-gray-200 px-6 py-4 dark:border-gray-800">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-500 dark:bg-brand-500/15 dark:text-brand-400">
                    <Settings class="h-5 w-5" />
                </div>
                <div>
                    <h2 class="text-base font-semibold text-gray-800 dark:text-white/90">Konfigurasi Ujian &amp; Durasi</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Atur nama ujian, nilai minimum kelulusan, peraturan, dan durasi tiap tahap.</p>
                </div>
            </div>

            <div class="p-6">
                <div
                    v-if="saved"
                    class="mb-5 flex items-center gap-2.5 rounded-xl border border-success-200 bg-success-50 px-4 py-3 text-sm font-medium text-success-700 dark:border-success-500/30 dark:bg-success-500/15 dark:text-success-400"
                >
                    <CheckCircle2 class="h-4 w-4 shrink-0" />
                    <span>Pengaturan tes berhasil diperbarui.</span>
                </div>

                <form class="space-y-5" @submit.prevent="submit">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Nama Tes</label>
                            <input
                                v-model="form.nama_tes"
                                type="text"
                                required
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-3.5 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Nilai Minimum Kelulusan</label>
                            <input
                                v-model="form.nilai_minimum"
                                type="number"
                                required
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-3.5 py-2.5 text-sm text-gray-800 tabular-nums shadow-theme-xs focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                            />
                        </div>
                    </div>

                    <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-900/50">
                        <div class="mb-3 flex items-center gap-2 text-xs font-semibold text-gray-700 dark:text-gray-300">
                            <Clock class="h-4 w-4 text-brand-500" />
                            <span>Durasi Pengerjaan (Menit)</span>
                        </div>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-gray-500 dark:text-gray-400">Tes 1</label>
                                <input v-model="form.waktu_12" type="number" required class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm tabular-nums dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-gray-500 dark:text-gray-400">Tes 2</label>
                                <input v-model="form.waktu_2" type="number" required class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm tabular-nums dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-gray-500 dark:text-gray-400">DISC</label>
                                <input v-model="form.waktu_3" type="number" required class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm tabular-nums dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-gray-500 dark:text-gray-400">PAPI</label>
                                <input v-model="form.waktu_4" type="number" required class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm tabular-nums dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" />
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Peraturan Tes (HTML / Teks)</label>
                        <textarea
                            v-model="form.peraturan"
                            rows="5"
                            class="w-full rounded-lg border border-gray-300 bg-transparent px-3.5 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                        />
                    </div>

                    <div class="flex justify-end border-t border-gray-100 pt-4 dark:border-gray-800">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600 disabled:opacity-60"
                        >
                            <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
                            <Save v-else class="h-4 w-4" />
                            <span>Simpan Pengaturan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
