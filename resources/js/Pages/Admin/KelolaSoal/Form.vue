<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Loader2, Save } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { htmlToPlainText } from '@/utils/html';

const props = defineProps<{
    mode: 'create' | 'edit';
    sPage: number;
    soalData?: {
        id_soal: number;
        soal: string;
        a: string;
        b: string;
        c: string;
        d?: string;
        knc_jawaban?: string;
        poin_a?: number | string;
        poin_b?: number | string;
        poin_c?: number | string;
        gambar?: string;
    } | null;
}>();

const backUrl = props.sPage === 1 ? '/kelola-soal-12' : '/kelola-soal-2';

const form = useForm({
    id_soal: props.soalData?.id_soal ?? '',
    soal: htmlToPlainText(props.soalData?.soal ?? '', true),
    a: props.soalData?.a ?? '',
    b: props.soalData?.b ?? '',
    c: props.soalData?.c ?? '',
    d: props.soalData?.d ?? '',
    knc_jawaban: props.soalData?.knc_jawaban ?? 'A',
    poin_a: String(props.soalData?.poin_a ?? 0),
    poin_b: String(props.soalData?.poin_b ?? 0),
    poin_c: String(props.soalData?.poin_c ?? 0),
    'file-0': null as File | null,
});

const submit = () => {
    const endpoint = props.mode === 'edit' ? `/act-edit-soal?s=${props.sPage}` : `/act-tambah-soal?s=${props.sPage}`;
    form.post(endpoint, { forceFormData: true });
};
</script>

<template>
    <Head :title="`${mode === 'edit' ? 'Edit' : 'Tambah'} Soal Tes ${sPage}`" />

    <AdminLayout :title="`${mode === 'edit' ? 'Edit' : 'Tambah'} Soal Tes ${sPage}`">
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <Link
                    :href="backUrl"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3.5 py-2 text-xs font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800"
                >
                    <ArrowLeft class="h-3.5 w-3.5" />
                    <span>Kembali ke Daftar Soal</span>
                </Link>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="border-b border-gray-200 px-6 py-4 dark:border-gray-800">
                    <h2 class="text-base font-semibold text-gray-800 dark:text-white/90">
                        {{ mode === 'edit' ? 'Perbarui Soal' : 'Buat Soal Baru' }} (Tes {{ sPage }})
                    </h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Lengkapi pertanyaan, lampiran gambar jika ada, dan pilihan jawaban.</p>
                </div>

                <form class="space-y-5 p-6" @submit.prevent="submit">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Pertanyaan</label>
                        <textarea
                            v-model="form.soal"
                            rows="4"
                            required
                            class="w-full rounded-lg border border-gray-300 bg-transparent px-3.5 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                        />
                    </div>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Pilihan A</label>
                            <input v-model="form.a" type="text" required class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-3.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Pilihan B</label>
                            <input v-model="form.b" type="text" required class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-3.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Pilihan C</label>
                            <input v-model="form.c" type="text" required class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-3.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" />
                        </div>
                        <div v-if="sPage === 1">
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Pilihan D</label>
                            <input v-model="form.d" type="text" required class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-3.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Gambar (Opsional)</label>
                            <input
                                type="file"
                                accept="image/*"
                                class="block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-600 file:mr-3 file:rounded-md file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-brand-600 hover:file:bg-brand-100 dark:border-gray-700 dark:text-gray-400 dark:file:bg-brand-500/15 dark:file:text-brand-400"
                                @change="(e) => (form['file-0'] = (e.target as HTMLInputElement).files?.[0] ?? null)"
                            />
                            <img
                                v-if="soalData?.gambar"
                                :src="`/assets/foto/${soalData.gambar}`"
                                alt="Gambar Soal"
                                class="mt-3 h-28 rounded-xl border border-gray-200 object-contain p-1 dark:border-gray-700"
                            />
                        </div>

                        <div v-if="sPage === 1">
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Kunci Jawaban</label>
                            <select
                                v-model="form.knc_jawaban"
                                class="h-11 w-full rounded-lg border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                            >
                                <option value="A">A</option>
                                <option value="B">B</option>
                                <option value="C">C</option>
                                <option value="D">D</option>
                            </select>
                        </div>

                        <div v-else class="grid grid-cols-3 gap-3">
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Poin A</label>
                                <input v-model="form.poin_a" type="number" required class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm tabular-nums dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" />
                            </div>
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Poin B</label>
                                <input v-model="form.poin_b" type="number" required class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm tabular-nums dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" />
                            </div>
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Poin C</label>
                                <input v-model="form.poin_c" type="number" required class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm tabular-nums dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" />
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-gray-100 pt-4 dark:border-gray-800">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600 disabled:opacity-60"
                        >
                            <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
                            <Save v-else class="h-4 w-4" />
                            <span>Simpan Soal</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
