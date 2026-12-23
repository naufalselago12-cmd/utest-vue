<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowRight, KeyRound, Loader2, Mail } from 'lucide-vue-next';
import AuthLayout from '@/Layouts/AuthLayout.vue';

const form = useForm({
    access_code: '',
    email: '',
});

const submit = () => {
    form.post('/akses/verify');
};
</script>

<template>
    <Head title="Akses Sesi Psikotes" />

    <AuthLayout subtitle="Masukkan kode akses sesi dari HR beserta alamat email Anda untuk memulai atau melanjutkan psikotes.">
        <div class="space-y-6">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                    <KeyRound class="h-3.5 w-3.5" />
                    Portal Peserta — By Code
                </span>
                <h2 class="mt-3 text-2xl font-bold text-slate-900">Masuk dengan Kode Sesi</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Tidak perlu membuat akun. Masukkan kode akses dan email aktif Anda. Jika sebelumnya terputus, gunakan email yang sama untuk melanjutkan.
                </p>
            </div>

            <form class="space-y-4" @submit.prevent="submit">
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">Kode Sesi Psikotes</label>
                    <div class="relative">
                        <KeyRound class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            v-model="form.access_code"
                            type="text"
                            required
                            autocomplete="off"
                            placeholder="Contoh: PSI-ABCD-1234"
                            class="h-11 w-full rounded-xl border border-slate-300 bg-white pr-4 pl-10 font-mono text-sm uppercase tracking-wider text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-hidden"
                        />
                    </div>
                    <p v-if="form.errors.access_code" class="mt-1.5 text-xs text-red-600">{{ form.errors.access_code }}</p>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">Alamat Email Anda</label>
                    <div class="relative">
                        <Mail class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            v-model="form.email"
                            type="email"
                            required
                            autocomplete="email"
                            placeholder="nama@email.com"
                            class="h-11 w-full rounded-xl border border-slate-300 bg-white pr-4 pl-10 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-hidden"
                        />
                    </div>
                    <p v-if="form.errors.email" class="mt-1.5 text-xs text-red-600">{{ form.errors.email }}</p>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:opacity-60"
                >
                    <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
                    <template v-else>
                        <span>Validasi &amp; Lanjutkan</span>
                        <ArrowRight class="h-4 w-4" />
                    </template>
                </button>
            </form>

            <div class="border-t border-slate-100 pt-4 text-center text-xs text-slate-500">
                HR / Administrator?
                <Link href="/login" class="font-semibold text-indigo-600 hover:text-indigo-700">Masuk ke Panel HR</Link>
            </div>
        </div>
    </AuthLayout>
</template>
