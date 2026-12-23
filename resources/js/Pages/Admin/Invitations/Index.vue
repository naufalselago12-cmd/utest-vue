<script setup lang="ts">
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Ban,
    BarChart3,
    Check,
    CheckCircle2,
    Clock,
    Copy,
    Mail,
    Search,
    Send,
    Trash2,
    UserPlus,
    Users,
} from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ConfirmModal from '@/Components/Admin/ConfirmModal.vue';

interface InvitationItem {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    position: string | null;
    invite_url: string;
    invitation_status: 'pending' | 'sent' | 'opened' | 'used' | 'revoked';
    stage_key: string;
    stage_label: string;
    sent_at: string | null;
    expires_at: string | null;
    modules: string[];
    attempt_id: number | null;
    submitted_at: string | null;
}

interface PaginatedInvitations {
    data: InvitationItem[];
    current_page: number;
    last_page: number;
    total: number;
    links: Array<{ url: string | null; label: string; active: boolean }>;
}

const props = defineProps<{
    invitations: PaginatedInvitations;
    stats: {
        total: number;
        waiting: number;
        in_progress: number;
        scored: number;
    };
    filters: {
        search: string;
        stage: string;
    };
    createdInviteUrl: string | null;
}>();

const search = ref(props.filters.search);
const stage = ref(props.filters.stage);
const copiedId = ref<number | null>(null);
const copiedBanner = ref(false);
const deleteTarget = ref<InvitationItem | null>(null);

let debounceTimer: ReturnType<typeof setTimeout> | null = null;

const applyFilters = () => {
    router.get(
        '/admin/invitations',
        {
            search: search.value || undefined,
            stage: stage.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

watch(stage, applyFilters);
watch(search, () => {
    if (debounceTimer) clearTimeout(debounceTimer);
    debounceTimer = setTimeout(applyFilters, 300);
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

const stageBadgeClass = (key: string): string => {
    switch (key) {
        case 'scored':
        case 'submitted':
            return 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400';
        case 'in_progress':
        case 'consented':
        case 'profile_completed':
        case 'verified':
            return 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400';
        case 'opened':
        case 'sent':
            return 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300';
        case 'revoked':
        case 'expired':
            return 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400';
        default:
            return 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300';
    }
};

const copyLink = async (item: InvitationItem) => {
    await navigator.clipboard.writeText(item.invite_url);
    copiedId.value = item.id;
    setTimeout(() => {
        if (copiedId.value === item.id) copiedId.value = null;
    }, 2000);
};

const copyBannerLink = async () => {
    if (!props.createdInviteUrl) return;
    await navigator.clipboard.writeText(props.createdInviteUrl);
    copiedBanner.value = true;
    setTimeout(() => {
        copiedBanner.value = false;
    }, 2000);
};

const sendEmail = (item: InvitationItem) => {
    router.post(`/admin/invitations/${item.id}/send`, {}, { preserveScroll: true });
};

const revokeInvitation = (item: InvitationItem) => {
    router.patch(`/admin/invitations/${item.id}/revoke`, {}, { preserveScroll: true });
};

const confirmDelete = () => {
    if (!deleteTarget.value) return;
    router.delete(`/admin/invitations/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleteTarget.value = null;
        },
    });
};
</script>

<template>
    <Head title="Undang Kandidat" />

    <AdminLayout title="Undang Kandidat">
        <div class="space-y-6">
            <!-- Ready-to-copy Banner right after creating an invitation -->
            <div
                v-if="createdInviteUrl"
                class="flex flex-col gap-3 rounded-2xl border border-indigo-200 bg-indigo-50/70 p-4 dark:border-indigo-500/30 dark:bg-indigo-500/10 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="min-w-0 flex-1">
                    <div class="text-xs font-semibold text-indigo-900 dark:text-indigo-200">
                        Link Undangan Siap Dibagikan (Langsung Aktif)
                    </div>
                    <p class="mt-0.5 truncate font-mono text-xs text-indigo-700 dark:text-indigo-300">
                        {{ createdInviteUrl }}
                    </p>
                </div>
                <button
                    type="button"
                    class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700"
                    @click="copyBannerLink"
                >
                    <Check v-if="copiedBanner" class="h-4 w-4" />
                    <Copy v-else class="h-4 w-4" />
                    <span>{{ copiedBanner ? 'Link Tersalin' : 'Salin Link' }}</span>
                </button>
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 sm:gap-5">
                <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03] sm:p-5">
                    <div class="flex items-center justify-between text-xs text-gray-500">
                        <span>Total Undangan</span>
                        <Users class="h-4 w-4 text-gray-400" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-gray-800 tabular-nums dark:text-white/90">{{ stats.total }}</p>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03] sm:p-5">
                    <div class="flex items-center justify-between text-xs text-gray-500">
                        <span>Menunggu Kandidat</span>
                        <Mail class="h-4 w-4 text-indigo-500" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-indigo-600 tabular-nums dark:text-indigo-400">{{ stats.waiting }}</p>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03] sm:p-5">
                    <div class="flex items-center justify-between text-xs text-gray-500">
                        <span>Sedang Mengerjakan</span>
                        <Clock class="h-4 w-4 text-brand-500" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-brand-600 tabular-nums dark:text-brand-400">{{ stats.in_progress }}</p>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03] sm:p-5">
                    <div class="flex items-center justify-between text-xs text-gray-500">
                        <span>Selesai &amp; Dinilai</span>
                        <CheckCircle2 class="h-4 w-4 text-success-500" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-success-600 tabular-nums dark:text-success-400">{{ stats.scored }}</p>
                </div>
            </div>

            <!-- Main Card -->
            <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="flex flex-col gap-3 border-b border-gray-200 p-5 dark:border-gray-800 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-gray-800 dark:text-white/90">Daftar Undangan Kandidat (Personal)</h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Undang kandidat secara individual dengan link unik yang langsung aktif.
                        </p>
                    </div>
                    <Link
                        href="/admin/invitations/create"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600"
                    >
                        <UserPlus class="h-4 w-4" />
                        <span>Undang Kandidat</span>
                    </Link>
                </div>

                <!-- Filters -->
                <div class="grid grid-cols-1 gap-3 border-b border-gray-100 p-4 dark:border-gray-800 sm:grid-cols-3">
                    <div class="relative sm:col-span-2">
                        <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400" />
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari nama, email, atau nomor HP kandidat..."
                            class="h-10 w-full rounded-lg border border-gray-300 bg-transparent pr-3 pl-9 text-sm text-gray-800 focus:border-brand-300 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                        />
                    </div>
                    <select
                        v-model="stage"
                        class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-700 focus:border-brand-300 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                    >
                        <option value="">Semua Status</option>
                        <option value="pending">Belum Dikirim</option>
                        <option value="sent">Terkirim</option>
                        <option value="opened">Dibuka</option>
                        <option value="in_progress">Sedang Mengerjakan</option>
                        <option value="scored">Selesai &amp; Dinilai</option>
                        <option value="revoked">Dicabut</option>
                    </select>
                </div>

                <!-- Table -->
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                        <thead class="bg-gray-50 dark:bg-gray-900/50">
                            <tr>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Kandidat</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Paket Tes</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Batas Waktu</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Status</th>
                                <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-gray-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr v-if="invitations.data.length === 0">
                                <td colspan="5" class="px-5 py-12 text-center text-sm text-gray-500 dark:text-gray-400">
                                    Belum ada undangan kandidat. Klik <strong>Undang Kandidat</strong> untuk memulai.
                                </td>
                            </tr>
                            <tr
                                v-for="item in invitations.data"
                                :key="item.id"
                                class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]"
                            >
                                <td class="px-5 py-4">
                                    <div class="text-sm font-semibold text-gray-800 dark:text-white/90">{{ item.name }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ item.email }}<span v-if="item.position"> • {{ item.position }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap gap-1">
                                        <span
                                            v-for="mod in item.modules"
                                            :key="mod"
                                            class="rounded-md bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300"
                                        >
                                            {{ mod }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-xs text-gray-500 dark:text-gray-400">
                                    {{ formatDateTime(item.expires_at) }}
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium" :class="stageBadgeClass(item.stage_key)">
                                        {{ item.stage_label }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <Link
                                            v-if="item.attempt_id"
                                            :href="`/admin/attempts/${item.attempt_id}`"
                                            class="inline-flex h-8 items-center gap-1 rounded-lg bg-indigo-600 px-2.5 text-xs font-medium text-white hover:bg-indigo-700"
                                        >
                                            <BarChart3 class="h-3.5 w-3.5" />
                                            <span>Hasil</span>
                                        </Link>

                                        <button
                                            v-if="item.invitation_status !== 'revoked'"
                                            type="button"
                                            class="inline-flex h-8 items-center gap-1 rounded-lg border border-gray-200 px-2.5 text-xs font-medium text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
                                            title="Salin Link Unik"
                                            @click="copyLink(item)"
                                        >
                                            <Check v-if="copiedId === item.id" class="h-3.5 w-3.5 text-success-600" />
                                            <Copy v-else class="h-3.5 w-3.5" />
                                            <span>{{ copiedId === item.id ? 'Tersalin' : 'Link' }}</span>
                                        </button>

                                        <button
                                            v-if="item.invitation_status !== 'revoked' && item.invitation_status !== 'used'"
                                            type="button"
                                            class="inline-flex h-8 items-center gap-1 rounded-lg border border-brand-200 bg-brand-50/60 px-2.5 text-xs font-medium text-brand-700 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300"
                                            title="Kirim Email Undangan"
                                            @click="sendEmail(item)"
                                        >
                                            <Send class="h-3.5 w-3.5" />
                                            <span>{{ item.sent_at ? 'Kirim Ulang' : 'Kirim' }}</span>
                                        </button>

                                        <button
                                            v-if="!item.attempt_id && item.invitation_status !== 'revoked'"
                                            type="button"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 text-warning-600 hover:bg-warning-50 dark:border-gray-700 dark:text-warning-400"
                                            title="Cabut Undangan"
                                            @click="revokeInvitation(item)"
                                        >
                                            <Ban class="h-3.5 w-3.5" />
                                        </button>

                                        <button
                                            v-if="!item.attempt_id"
                                            type="button"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 text-error-600 hover:bg-error-50 dark:border-gray-700 dark:text-error-400"
                                            title="Hapus Undangan"
                                            @click="deleteTarget = item"
                                        >
                                            <Trash2 class="h-3.5 w-3.5" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div
                    v-if="invitations.last_page > 1"
                    class="flex flex-wrap items-center justify-between gap-2 border-t border-gray-200 px-5 py-3 dark:border-gray-800"
                >
                    <span class="text-xs text-gray-500">Total {{ invitations.total }} undangan</span>
                    <div class="flex items-center gap-1">
                        <template v-for="(link, idx) in invitations.links" :key="idx">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                class="rounded-lg px-3 py-1.5 text-xs font-medium"
                                :class="link.active ? 'bg-brand-500 text-white' : 'border border-gray-200 text-gray-600 hover:bg-gray-100'"
                                v-html="link.label"
                            />
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <ConfirmModal
            :open="deleteTarget !== null"
            title="Hapus Undangan Kandidat?"
            :message="`Undangan untuk '${deleteTarget?.name ?? ''}' akan dihapus permanen.`"
            confirm-text="Ya, Hapus"
            variant="danger"
            @cancel="deleteTarget = null"
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
