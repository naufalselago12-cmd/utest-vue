<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { AlertTriangle, ArrowRight, CalendarClock, Clock, Layers, Loader2, Mail } from 'lucide-vue-next';
import AuthLayout from '@/Layouts/AuthLayout.vue';

interface InvitationPreview {
    name: string;
    masked_email: string;
    session_title: string;
    session_description: string | null;
    starts_at: string | null;
    ends_at: string | null;
    modules_count: number;
    total_duration: number;
}

const props = defineProps<{
    token: string;
    invitation: InvitationPreview | null;
    errorReason: string | null;
}>();

const form = useForm({
    email: '',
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

const submit = () => {
    form.post(`/invite/${props.token}/verify`);
};
</script>

<template>
    <Head title="Verifikasi Undangan Psikotes" />

    <AuthLayout subtitle="Anda menerima undangan pribadi untuk mengikuti sesi psikotes online. Verifikasi email Anda untuk melanjutkan.">
        <div v-if="!invitation || errorReason" class="space-y-4 text-center">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-red-50 text-red-600">
                <AlertTriangle class="h-6 w-6" />
            </div>
            <h2 class="text-xl font-bold text-slate-900">Undangan Tidak Dapat Digunakan</h2>
            <p class="text-sm text-slate-600">
                {{ errorReason ?? 'Link undangan tidak ditemukan atau sudah tidak berlaku.' }}
            </p>
            <div class="pt-2">
                <Link
                    href="/akses"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >
                    Masuk dengan Kode Sesi
                </Link>
            </div>
        </div>

        <div v-else class="space-y-6">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">
                    <Mail class="h-3.5 w-3.5" />
                    Undangan Personal — By Invitation
                </span>
                <h2 class="mt-3 text-2xl font-bold text-slate-900">Halo, {{ invitation.name }}</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Anda diundang untuk mengikuti sesi psikotes berikut:
                </p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-2.5">
                <div class="text-base font-bold text-slate-900">{{ invitation.session_title }}</div>
                <p v-if="invitation.session_description" class="text-xs text-slate-600">
                    {{ invitation.session_description }}
                </p>
                <div class="flex flex-wrap gap-4 pt-1 text-xs text-slate-600">
                    <span class="inline-flex items-center gap-1.5">
                        <Layers class="h-3.5 w-3.5 text-indigo-500" />
                        {{ invitation.modules_count }} modul tes
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <Clock class="h-3.5 w-3.5 text-indigo-500" />
                        Total {{ invitation.total_duration }} menit
                    </span>
                </div>
                <div class="flex items-start gap-1.5 text-xs text-slate-500">
                    <CalendarClock class="mt-0.5 h-3.5 w-3.5 shrink-0 text-indigo-500" />
                    <span>{{ formatDateTime(invitation.starts_at) }} &ndash; {{ formatDateTime(invitation.ends_at) }}</span>
                </div>
            </div>

            <form class="space-y-4" @submit.prevent="submit">
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                        Konfirmasi Alamat Email Anda
                    </label>
                    <p class="mb-2 text-xs text-slate-500">
                        Masukkan email yang terdaftar pada undangan ini (petunjuk: <span class="font-mono font-semibold text-slate-700">{{ invitation.masked_email }}</span>).
                    </p>
                    <div class="relative">
                        <Mail class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            v-model="form.email"
                            type="email"
                            required
                            autocomplete="email"
                            placeholder="Masukkan alamat email lengkap"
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
                        <span>Verifikasi Identitas &amp; Lanjutkan</span>
                        <ArrowRight class="h-4 w-4" />
                    </template>
                </button>
            </form>
        </div>
    </AuthLayout>
</template>
