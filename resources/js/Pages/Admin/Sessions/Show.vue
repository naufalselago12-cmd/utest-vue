<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Ban,
    BarChart3,
    CalendarClock,
    Check,
    CheckCircle2,
    Clock,
    Copy,
    KeyRound,
    Layers,
    Lock,
    Mail,
    Pencil,
    Play,
    RefreshCw,
    Send,
    ShieldCheck,
    Trash2,
    UserPlus,
    Users,
} from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';

interface SessionModuleRow {
    id: number;
    test_module_id: number;
    code: string | null;
    name: string | null;
    sort_order: number;
    duration_minutes: number;
    min_score: number | null;
}

interface InvitationDetail {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    status: 'pending' | 'sent' | 'opened' | 'used' | 'revoked';
    status_label: string;
    invite_url: string;
    sent_at: string | null;
    opened_at: string | null;
}

interface SessionDetail {
    id: number;
    title: string;
    description: string | null;
    access_method: 'invitation' | 'code';
    access_method_label: string;
    access_code: string | null;
    quota: number | null;
    remaining_quota: number | null;
    starts_at: string | null;
    ends_at: string | null;
    status: 'draft' | 'scheduled' | 'active' | 'closed';
    status_label: string;
    is_open_now: boolean;
    rules: {
        require_camera: boolean;
        anti_tab_switch: boolean;
        show_result_to_participant: boolean;
        instructions: string;
        consent_text: string;
    };
    invitations_count: number;
    attempts_count: number;
    modules: SessionModuleRow[];
}

const props = defineProps<{
    session: SessionDetail;
    invitation: InvitationDetail | null;
}>();

const copiedCode = ref(false);
const copiedInviteLink = ref(false);

const addInviteForm = useForm({
    name: '',
    email: '',
    phone: '',
});

const totalDuration = computed(() =>
    props.session.modules.reduce((acc, m) => acc + m.duration_minutes, 0),
);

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

const statusBadgeClass = (value: SessionDetail['status']): string => {
    switch (value) {
        case 'active':
            return 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400';
        case 'scheduled':
            return 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400';
        case 'closed':
            return 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400';
        default:
            return 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400';
    }
};

const inviteBadgeClass = (value: InvitationDetail['status']): string => {
    switch (value) {
        case 'used':
            return 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400';
        case 'opened':
            return 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400';
        case 'sent':
            return 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300';
        case 'revoked':
            return 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400';
        default:
            return 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300';
    }
};

const changeStatus = (status: 'draft' | 'scheduled' | 'active' | 'closed') => {
    router.patch(`/admin/sessions/${props.session.id}/status`, { status }, { preserveScroll: true });
};

const regenerateCode = () => {
    router.post(`/admin/sessions/${props.session.id}/regenerate-code`, {}, { preserveScroll: true });
};

const copyAccessCode = async () => {
    if (!props.session.access_code) return;
    await navigator.clipboard.writeText(props.session.access_code);
    copiedCode.value = true;
    setTimeout(() => {
        copiedCode.value = false;
    }, 2000);
};

const copyPersonalLink = async () => {
    if (!props.invitation) return;
    await navigator.clipboard.writeText(props.invitation.invite_url);
    copiedInviteLink.value = true;
    setTimeout(() => {
        copiedInviteLink.value = false;
    }, 2000);
};

const submitAddInvitation = () => {
    addInviteForm.post(`/admin/sessions/${props.session.id}/invitations`, {
        preserveScroll: true,
        onSuccess: () => {
            addInviteForm.reset();
        },
    });
};

const sendInvite = () => {
    if (!props.invitation) return;
    router.post(`/admin/sessions/${props.session.id}/invitations/${props.invitation.id}/send`, {}, { preserveScroll: true });
};

const regenerateInviteLink = () => {
    if (!props.invitation) return;
    router.post(`/admin/sessions/${props.session.id}/invitations/${props.invitation.id}/regenerate`, {}, { preserveScroll: true });
};

const revokeInvite = () => {
    if (!props.invitation) return;
    router.patch(`/admin/sessions/${props.session.id}/invitations/${props.invitation.id}/revoke`, {}, { preserveScroll: true });
};

const deleteInvite = () => {
    if (!props.invitation) return;
    router.delete(`/admin/sessions/${props.session.id}/invitations/${props.invitation.id}`, { preserveScroll: true });
};
</script>

<template>
    <Head :title="session.title" />

    <AdminLayout :title="session.title">
        <div class="space-y-6">
            <!-- Top Bar -->
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <Link
                    href="/admin/sessions"
                    class="inline-flex items-center gap-1.5 text-sm font-medium text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white"
                >
                    <ArrowLeft class="h-4 w-4" />
                    <span>Kembali ke Daftar Sesi</span>
                </Link>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        v-if="session.status !== 'active'"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-success-600 px-3.5 py-2 text-xs font-medium text-white hover:bg-success-700"
                        @click="changeStatus('active')"
                    >
                        <Play class="h-3.5 w-3.5" />
                        <span>Aktifkan Sesi</span>
                    </button>
                    <button
                        v-if="session.status === 'draft'"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-brand-500 px-3.5 py-2 text-xs font-medium text-white hover:bg-brand-600"
                        @click="changeStatus('scheduled')"
                    >
                        <CalendarClock class="h-3.5 w-3.5" />
                        <span>Jadwalkan</span>
                    </button>
                    <button
                        v-if="session.status === 'active' || session.status === 'scheduled'"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200"
                        @click="changeStatus('closed')"
                    >
                        <Lock class="h-3.5 w-3.5" />
                        <span>Tutup Sesi</span>
                    </button>
                    <Link
                        :href="`/admin/sessions/${session.id}/results`"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3.5 py-2 text-xs font-medium text-white hover:bg-indigo-700"
                    >
                        <BarChart3 class="h-3.5 w-3.5" />
                        <span>Hasil &amp; Scoring ({{ session.attempts_count }})</span>
                    </Link>
                    <Link
                        :href="`/admin/sessions/${session.id}/edit`"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200"
                    >
                        <Pencil class="h-3.5 w-3.5" />
                        <span>Edit</span>
                    </Link>
                </div>
            </div>

            <!-- Overview Header Card -->
            <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="statusBadgeClass(session.status)">
                                {{ session.status_label }}
                            </span>
                            <span
                                class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium"
                                :class="session.access_method === 'invitation'
                                    ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300'
                                    : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300'"
                            >
                                <Mail v-if="session.access_method === 'invitation'" class="h-3 w-3" />
                                <KeyRound v-else class="h-3 w-3" />
                                {{ session.access_method_label }}
                            </span>
                        </div>
                        <h1 class="mt-2 text-xl font-bold text-gray-900 dark:text-white">{{ session.title }}</h1>
                        <p v-if="session.description" class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            {{ session.description }}
                        </p>
                    </div>
                </div>

                <!-- Summary Grid -->
                <div class="mt-6 grid grid-cols-1 gap-4 border-t border-gray-100 pt-5 dark:border-gray-800 sm:grid-cols-3">
                    <div class="flex items-start gap-3">
                        <CalendarClock class="mt-0.5 h-5 w-5 text-brand-500" />
                        <div class="text-xs">
                            <div class="font-semibold text-gray-700 dark:text-gray-200">Jadwal Sesi</div>
                            <div class="mt-0.5 text-gray-500 dark:text-gray-400">Mulai: {{ formatDateTime(session.starts_at) }}</div>
                            <div class="text-gray-500 dark:text-gray-400">Selesai: {{ formatDateTime(session.ends_at) }}</div>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <Layers class="mt-0.5 h-5 w-5 text-brand-500" />
                        <div class="text-xs">
                            <div class="font-semibold text-gray-700 dark:text-gray-200">Paket Tes</div>
                            <div class="mt-0.5 text-gray-500 dark:text-gray-400">
                                {{ session.modules.length }} modul • Total {{ totalDuration }} menit
                            </div>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <Users class="mt-0.5 h-5 w-5 text-brand-500" />
                        <div class="text-xs">
                            <div class="font-semibold text-gray-700 dark:text-gray-200">Partisipasi</div>
                            <div v-if="session.access_method === 'code'" class="mt-0.5 text-gray-500 dark:text-gray-400">
                                {{ session.attempts_count }} / {{ session.quota }} peserta (Sisa kuota: {{ session.remaining_quota }})
                            </div>
                            <div v-else class="mt-0.5 text-gray-500 dark:text-gray-400">
                                Personal (1 Peserta) • {{ session.attempts_count > 0 ? 'Sudah masuk' : 'Belum mulai' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Access Method: By Code -->
            <div v-if="session.access_method === 'code'" class="rounded-2xl border border-emerald-200 bg-emerald-50/40 p-6 dark:border-emerald-500/30 dark:bg-emerald-500/10">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-sm font-semibold text-emerald-900 dark:text-emerald-200">Kode Akses Sesi (By Code — Massal)</h2>
                        <p class="mt-0.5 text-xs text-emerald-700 dark:text-emerald-300">
                            Bagikan kode ini ke peserta untuk dimasukkan pada portal akses peserta (`/akses`).
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="rounded-xl border border-emerald-300 bg-white px-4 py-2 font-mono text-lg font-bold tracking-wider text-emerald-800 dark:border-emerald-500/40 dark:bg-gray-900 dark:text-emerald-300">
                            {{ session.access_code }}
                        </span>
                        <button
                            type="button"
                            class="inline-flex h-11 items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 text-xs font-medium text-white hover:bg-emerald-700"
                            @click="copyAccessCode"
                        >
                            <Check v-if="copiedCode" class="h-4 w-4" />
                            <Copy v-else class="h-4 w-4" />
                            <span>{{ copiedCode ? 'Tersalin' : 'Salin' }}</span>
                        </button>
                        <button
                            type="button"
                            class="inline-flex h-11 items-center gap-1.5 rounded-xl border border-emerald-300 bg-white px-3 text-xs font-medium text-emerald-700 hover:bg-emerald-50 dark:border-emerald-500/40 dark:bg-gray-900 dark:text-emerald-300"
                            title="Generate ulang kode akses"
                            @click="regenerateCode"
                        >
                            <RefreshCw class="h-4 w-4" />
                        </button>
                    </div>
                </div>
            </div>

            <!-- Access Method: By Invitation (Personal 1 Peserta) -->
            <div v-else class="rounded-2xl border border-indigo-200 bg-white p-6 dark:border-indigo-500/30 dark:bg-white/[0.03]">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-4 dark:border-gray-800">
                    <div>
                        <h2 class="text-base font-semibold text-gray-800 dark:text-white/90">Undangan Personal (1 Peserta)</h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Sesi ini ditujukan khusus untuk 1 kandidat dengan link unik pribadi.
                        </p>
                    </div>
                    <span
                        v-if="invitation"
                        class="inline-flex rounded-full px-3 py-1 text-xs font-semibold"
                        :class="inviteBadgeClass(invitation.status)"
                    >
                        {{ invitation.status_label }}
                    </span>
                </div>

                <!-- Existing Personal Invitation Card -->
                <div v-if="invitation" class="mt-5 space-y-4">
                    <div class="grid grid-cols-1 gap-4 rounded-xl bg-gray-50 p-4 dark:bg-gray-900/40 sm:grid-cols-3">
                        <div>
                            <div class="text-[11px] font-medium text-gray-500">Nama Peserta</div>
                            <div class="mt-0.5 text-sm font-semibold text-gray-900 dark:text-white">{{ invitation.name }}</div>
                        </div>
                        <div>
                            <div class="text-[11px] font-medium text-gray-500">Email</div>
                            <div class="mt-0.5 text-sm font-medium text-gray-800 dark:text-gray-200">{{ invitation.email }}</div>
                        </div>
                        <div>
                            <div class="text-[11px] font-medium text-gray-500">No. HP / WhatsApp</div>
                            <div class="mt-0.5 text-sm text-gray-700 dark:text-gray-300">{{ invitation.phone ?? '-' }}</div>
                        </div>
                    </div>

                    <!-- Unique Link Bar -->
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-gray-600 dark:text-gray-300">Link Unik Peserta</label>
                        <div class="flex flex-col gap-2 sm:flex-row">
                            <input
                                :value="invitation.invite_url"
                                type="text"
                                readonly
                                class="h-10 flex-1 rounded-lg border border-gray-300 bg-gray-50 px-3 font-mono text-xs text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                            />
                            <button
                                type="button"
                                class="inline-flex h-10 items-center justify-center gap-1.5 rounded-lg bg-indigo-600 px-4 text-xs font-medium text-white hover:bg-indigo-700"
                                @click="copyPersonalLink"
                            >
                                <Check v-if="copiedInviteLink" class="h-4 w-4" />
                                <Copy v-else class="h-4 w-4" />
                                <span>{{ copiedInviteLink ? 'Link Tersalin' : 'Salin Link' }}</span>
                            </button>
                        </div>
                        <p v-if="invitation.sent_at" class="mt-1.5 text-xs text-gray-500">
                            Terakhir dikirim via email: {{ formatDateTime(invitation.sent_at) }}
                        </p>
                    </div>

                    <!-- Actions -->
                    <div class="flex flex-wrap items-center gap-2 pt-2">
                        <button
                            v-if="invitation.status !== 'revoked'"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-brand-500 px-4 py-2 text-xs font-medium text-white hover:bg-brand-600"
                            @click="sendInvite"
                        >
                            <Send class="h-3.5 w-3.5" />
                            <span>{{ invitation.sent_at ? 'Kirim Ulang Email' : 'Kirim Undangan via Email' }}</span>
                        </button>
                        <button
                            v-if="invitation.status !== 'used'"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200"
                            @click="regenerateInviteLink"
                        >
                            <RefreshCw class="h-3.5 w-3.5" />
                            <span>Generate Ulang Link</span>
                        </button>
                        <button
                            v-if="invitation.status !== 'used' && invitation.status !== 'revoked'"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-warning-300 bg-warning-50 px-3.5 py-2 text-xs font-medium text-warning-700 hover:bg-warning-100"
                            @click="revokeInvite"
                        >
                            <Ban class="h-3.5 w-3.5" />
                            <span>Cabut Undangan</span>
                        </button>
                        <button
                            v-if="invitation.status !== 'used'"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-error-200 bg-error-50 px-3.5 py-2 text-xs font-medium text-error-700 hover:bg-error-100"
                            @click="deleteInvite"
                        >
                            <Trash2 class="h-3.5 w-3.5" />
                            <span>Ganti Peserta</span>
                        </button>
                    </div>
                </div>

                <!-- Assign Single Invitee Form (if none assigned yet) -->
                <form v-else class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-12" @submit.prevent="submitAddInvitation">
                    <div class="sm:col-span-4">
                        <input
                            v-model="addInviteForm.name"
                            type="text"
                            required
                            placeholder="Nama lengkap peserta"
                            class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 focus:border-brand-300 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                        />
                        <p v-if="addInviteForm.errors.name" class="mt-1 text-xs text-error-600">{{ addInviteForm.errors.name }}</p>
                    </div>
                    <div class="sm:col-span-4">
                        <input
                            v-model="addInviteForm.email"
                            type="email"
                            required
                            placeholder="email@peserta.com"
                            class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 focus:border-brand-300 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                        />
                        <p v-if="addInviteForm.errors.email" class="mt-1 text-xs text-error-600">{{ addInviteForm.errors.email }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <input
                            v-model="addInviteForm.phone"
                            type="text"
                            placeholder="No. HP (opsional)"
                            class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 focus:border-brand-300 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                        />
                    </div>
                    <div class="sm:col-span-2">
                        <button
                            type="submit"
                            :disabled="addInviteForm.processing"
                            class="inline-flex h-10 w-full items-center justify-center gap-1.5 rounded-lg bg-brand-500 px-3 text-xs font-medium text-white hover:bg-brand-600 disabled:opacity-60"
                        >
                            <UserPlus class="h-3.5 w-3.5" />
                            <span>Tetapkan</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Modules & Rules Grid -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <!-- Ordered Modules -->
                <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                    <h2 class="text-base font-semibold text-gray-800 dark:text-white/90">Susunan Paket Tes</h2>
                    <div class="mt-4 space-y-2.5">
                        <div
                            v-for="mod in session.modules"
                            :key="mod.id"
                            class="flex items-center justify-between rounded-xl border border-gray-100 bg-gray-50 px-4 py-3 dark:border-gray-800 dark:bg-gray-900/40"
                        >
                            <div class="flex items-center gap-3">
                                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-brand-500 text-xs font-bold text-white">
                                    {{ mod.sort_order }}
                                </span>
                                <div>
                                    <div class="text-sm font-semibold text-gray-800 dark:text-white/90">{{ mod.name }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        Kode: {{ mod.code }}
                                        <span v-if="mod.min_score !== null"> • Min. Skor: {{ mod.min_score }}</span>
                                    </div>
                                </div>
                            </div>
                            <span class="inline-flex items-center gap-1 text-xs font-medium text-gray-600 dark:text-gray-300">
                                <Clock class="h-3.5 w-3.5 text-gray-400" />
                                {{ mod.duration_minutes }} menit
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Rules -->
                <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                    <div class="flex items-center gap-2">
                        <ShieldCheck class="h-5 w-5 text-brand-500" />
                        <h2 class="text-base font-semibold text-gray-800 dark:text-white/90">Aturan Pengerjaan</h2>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <span
                            class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-medium"
                            :class="session.rules.require_camera ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : 'bg-gray-100 text-gray-500 dark:bg-gray-800'"
                        >
                            <CheckCircle2 class="h-3.5 w-3.5" />
                            Kamera: {{ session.rules.require_camera ? 'Wajib' : 'Opsional' }}
                        </span>
                        <span
                            class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-medium"
                            :class="session.rules.anti_tab_switch ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : 'bg-gray-100 text-gray-500 dark:bg-gray-800'"
                        >
                            <CheckCircle2 class="h-3.5 w-3.5" />
                            Anti Pindah Tab: {{ session.rules.anti_tab_switch ? 'Aktif' : 'Nonaktif' }}
                        </span>
                        <span
                            class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-medium"
                            :class="session.rules.show_result_to_participant ? 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400' : 'bg-gray-100 text-gray-500 dark:bg-gray-800'"
                        >
                            Skor ke Peserta: {{ session.rules.show_result_to_participant ? 'Tampil' : 'Disembunyikan' }}
                        </span>
                    </div>

                    <div class="mt-4 space-y-3 text-xs text-gray-600 dark:text-gray-300">
                        <div>
                            <div class="font-semibold text-gray-700 dark:text-gray-200">Instruksi:</div>
                            <p class="mt-1 whitespace-pre-line rounded-lg bg-gray-50 p-3 dark:bg-gray-900/40">{{ session.rules.instructions }}</p>
                        </div>
                        <div>
                            <div class="font-semibold text-gray-700 dark:text-gray-200">Teks Persetujuan:</div>
                            <p class="mt-1 whitespace-pre-line rounded-lg bg-gray-50 p-3 dark:bg-gray-900/40">{{ session.rules.consent_text }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
