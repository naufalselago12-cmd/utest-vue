<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ArrowRight, CheckCircle2, Loader2, User } from 'lucide-vue-next';

interface ParticipantData {
    email: string;
    nama: string;
    phone: string;
    tgl_lahir: string;
    jk: string;
    alamat: string;
    pendidikan: string;
    posisi_dilamar: string;
}

const props = defineProps<{
    sessionTitle: string;
    participant: ParticipantData;
}>();

const form = useForm({
    nama: props.participant.nama,
    phone: props.participant.phone,
    tgl_lahir: props.participant.tgl_lahir,
    jk: props.participant.jk,
    pendidikan: props.participant.pendidikan,
    posisi_dilamar: props.participant.posisi_dilamar,
    alamat: props.participant.alamat,
});

const submit = () => {
    form.post('/sesi/profil');
};
</script>

<template>
    <Head title="Lengkapi Profil Peserta" />

    <div class="min-h-screen bg-slate-50 px-4 py-8 sm:px-6">
        <div class="mx-auto max-w-2xl space-y-6">
            <!-- Stepper -->
            <div class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white px-5 py-3.5 text-xs font-medium shadow-xs">
                <div class="flex items-center gap-1.5 text-emerald-600">
                    <CheckCircle2 class="h-4 w-4" />
                    <span>1. Validasi</span>
                </div>
                <div class="flex items-center gap-1.5 font-semibold text-indigo-600">
                    <span class="flex h-5 w-5 items-center justify-center rounded-full bg-indigo-600 text-[11px] text-white">2</span>
                    <span>Profil</span>
                </div>
                <div class="flex items-center gap-1.5 text-slate-400">
                    <span class="flex h-5 w-5 items-center justify-center rounded-full bg-slate-200 text-[11px] text-slate-600">3</span>
                    <span>Persetujuan</span>
                </div>
                <div class="flex items-center gap-1.5 text-slate-400">
                    <span class="flex h-5 w-5 items-center justify-center rounded-full bg-slate-200 text-[11px] text-slate-600">4</span>
                    <span>Psikotes</span>
                </div>
            </div>

            <!-- Form Card -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
                <div class="flex items-start gap-3 border-b border-slate-100 pb-5">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                        <User class="h-5 w-5" />
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-indigo-600">{{ sessionTitle }}</p>
                        <h1 class="text-xl font-bold text-slate-900">Lengkapi Profil Peserta</h1>
                        <p class="mt-0.5 text-xs text-slate-500">Pastikan data diri Anda akurat sebelum melanjutkan ke tahap instruksi.</p>
                    </div>
                </div>

                <form class="mt-6 space-y-4" @submit.prevent="submit">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold text-slate-600">Email Terverifikasi</label>
                            <input
                                :value="participant.email"
                                type="email"
                                disabled
                                class="h-10 w-full rounded-xl border border-slate-200 bg-slate-100 px-3.5 text-sm text-slate-600"
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Nama Lengkap *</label>
                            <input
                                v-model="form.nama"
                                type="text"
                                required
                                class="h-11 w-full rounded-xl border border-slate-300 px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-hidden"
                            />
                            <p v-if="form.errors.nama" class="mt-1 text-xs text-red-600">{{ form.errors.nama }}</p>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Nomor Telepon / WhatsApp *</label>
                            <input
                                v-model="form.phone"
                                type="text"
                                required
                                placeholder="08xxxxxxxxxx"
                                class="h-11 w-full rounded-xl border border-slate-300 px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-hidden"
                            />
                            <p v-if="form.errors.phone" class="mt-1 text-xs text-red-600">{{ form.errors.phone }}</p>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Tanggal Lahir *</label>
                            <input
                                v-model="form.tgl_lahir"
                                type="date"
                                required
                                class="h-11 w-full rounded-xl border border-slate-300 px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-hidden"
                            />
                            <p v-if="form.errors.tgl_lahir" class="mt-1 text-xs text-red-600">{{ form.errors.tgl_lahir }}</p>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Jenis Kelamin *</label>
                            <select
                                v-model="form.jk"
                                required
                                class="h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-hidden"
                            >
                                <option value="">Pilih jenis kelamin</option>
                                <option value="Laki-laki">Laki-laki</option>
                                <option value="Perempuan">Perempuan</option>
                            </select>
                            <p v-if="form.errors.jk" class="mt-1 text-xs text-red-600">{{ form.errors.jk }}</p>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Pendidikan Terakhir</label>
                            <input
                                v-model="form.pendidikan"
                                type="text"
                                placeholder="Contoh: S1 Psikologi"
                                class="h-11 w-full rounded-xl border border-slate-300 px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-hidden"
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Posisi yang Dilamar</label>
                            <input
                                v-model="form.posisi_dilamar"
                                type="text"
                                placeholder="Contoh: Staff Accounting"
                                class="h-11 w-full rounded-xl border border-slate-300 px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-hidden"
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Alamat Domisili</label>
                            <textarea
                                v-model="form.alamat"
                                rows="2"
                                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-hidden"
                            />
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-slate-100 pt-5">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="inline-flex h-11 items-center gap-2 rounded-xl bg-indigo-600 px-6 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:opacity-60"
                        >
                            <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
                            <template v-else>
                                <span>Simpan &amp; Lanjut ke Persetujuan</span>
                                <ArrowRight class="h-4 w-4" />
                            </template>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
