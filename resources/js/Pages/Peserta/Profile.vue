<script setup lang="ts">
import { computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { CheckCircle2, Loader2, Save } from 'lucide-vue-next';
import PesertaLayout from '@/Layouts/PesertaLayout.vue';
import type { SharedPageProps } from '@/types';

const props = defineProps<{
    profile: {
        username: string;
        nama: string;
        tgl_lahir: string | null;
        jk: string | null;
        email: string | null;
        telp: string | null;
        alamat: string | null;
    };
}>();

const page = usePage<SharedPageProps>();
const savedSuccess = computed(() => page.props.flash?.success === 'update');

const form = useForm({
    username: props.profile.username ?? '',
    nama: props.profile.nama ?? '',
    tgl_lahir: props.profile.tgl_lahir ?? '',
    jenis_kelamin: props.profile.jk ?? '',
    email: props.profile.email ?? '',
    no_telepon: props.profile.telp ?? '',
    alamat: props.profile.alamat ?? '',
});

const submit = () => {
    form.post('/set-profile');
};
</script>

<template>
    <Head title="Profil Peserta" />

    <PesertaLayout title="Profil Peserta">
        <div class="space-y-5">
            <div
                v-if="savedSuccess"
                class="flex items-center gap-2.5 rounded-xl border border-success-200 bg-success-50 px-4 py-3 text-sm font-medium text-success-700 dark:border-success-500/30 dark:bg-success-500/15 dark:text-success-400"
            >
                <CheckCircle2 class="h-4 w-4 shrink-0" />
                <span>Profil berhasil diperbarui.</span>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="border-b border-gray-200 px-6 py-4 dark:border-gray-800">
                    <h2 class="text-base font-semibold text-gray-800 dark:text-white/90">Data Diri Peserta</h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Pastikan data pribadi Anda sesuai sebelum memulai asesmen.</p>
                </div>

                <form class="space-y-5 p-6" @submit.prevent="submit">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Username</label>
                            <input
                                v-model="form.username"
                                type="text"
                                required
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-3.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                            />
                            <p v-if="form.errors.username" class="mt-1 text-xs text-error-600">{{ form.errors.username }}</p>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Nama Lengkap</label>
                            <input
                                v-model="form.nama"
                                type="text"
                                required
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-3.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Tanggal Lahir</label>
                            <input
                                v-model="form.tgl_lahir"
                                type="date"
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-3.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Jenis Kelamin</label>
                            <select
                                v-model="form.jenis_kelamin"
                                class="h-11 w-full rounded-lg border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                            >
                                <option value="">Pilih</option>
                                <option value="Laki-Laki">Laki-Laki</option>
                                <option value="Perempuan">Perempuan</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Email</label>
                            <input
                                v-model="form.email"
                                type="email"
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-3.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                            />
                            <p v-if="form.errors.email" class="mt-1 text-xs text-error-600">{{ form.errors.email }}</p>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">No. Telepon</label>
                            <input
                                v-model="form.no_telepon"
                                type="text"
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-3.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                            />
                            <p v-if="form.errors.no_telepon" class="mt-1 text-xs text-error-600">{{ form.errors.no_telepon }}</p>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Alamat</label>
                        <textarea
                            v-model="form.alamat"
                            rows="3"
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
                            <span>Simpan Perubahan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </PesertaLayout>
</template>
