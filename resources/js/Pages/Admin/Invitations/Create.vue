<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CheckCircle2,
    Clock,
    Link2,
    Loader2,
    Send,
    ShieldCheck,
    UserPlus,
} from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';

interface AvailableModule {
    id: number;
    code: string;
    name: string;
    description: string | null;
    default_duration_minutes: number;
}

interface SelectedModule {
    test_module_id: number;
    duration_minutes: number;
    min_score: string;
}

const props = defineProps<{
    availableModules: AvailableModule[];
}>();

const form = useForm({
    name: '',
    email: '',
    phone: '',
    position: '',
    expiry_preset: '3d' as '24h' | '3d' | '7d' | 'custom',
    custom_expires_at: '',
    require_camera: true,
    anti_tab_switch: true,
    show_result_to_participant: false,
    send_email: false,
    modules: props.availableModules.map((m) => ({
        test_module_id: m.id,
        duration_minutes: m.default_duration_minutes,
        min_score: '',
    })) as SelectedModule[],
});

const isSelected = (moduleId: number): boolean =>
    form.modules.some((m) => m.test_module_id === moduleId);

const getSelectedModule = (moduleId: number): SelectedModule | undefined =>
    form.modules.find((m) => m.test_module_id === moduleId);

const toggleModule = (mod: AvailableModule) => {
    const idx = form.modules.findIndex((m) => m.test_module_id === mod.id);
    if (idx >= 0) {
        form.modules.splice(idx, 1);
    } else {
        form.modules.push({
            test_module_id: mod.id,
            duration_minutes: mod.default_duration_minutes,
            min_score: '',
        });
    }
};

const totalDuration = computed(() =>
    form.modules.reduce((acc, m) => acc + (Number(m.duration_minutes) || 0), 0),
);

const submitWith = (sendEmail: boolean) => {
    form.send_email = sendEmail;
    form.post('/admin/invitations');
};
</script>

<template>
    <Head title="Undang Kandidat Psikotes" />

    <AdminLayout title="Undang Kandidat">
        <div class="mx-auto max-w-3xl space-y-6">
            <Link
                href="/admin/invitations"
                class="inline-flex items-center gap-1.5 text-sm font-medium text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white"
            >
                <ArrowLeft class="h-4 w-4" />
                <span>Kembali ke Daftar Undangan</span>
            </Link>

            <form class="space-y-6" @submit.prevent="submitWith(false)">
                <!-- 1. Data Kandidat -->
                <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                            <UserPlus class="h-5 w-5" />
                        </div>
                        <div>
                            <h2 class="text-base font-semibold text-gray-800 dark:text-white/90">1. Data Kandidat</h2>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Link undangan unik akan langsung aktif untuk kandidat ini.</p>
                        </div>
                    </div>

                    <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Nama Lengkap *</label>
                            <input
                                v-model="form.name"
                                type="text"
                                required
                                placeholder="Contoh: Budi Santoso"
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-3.5 text-sm text-gray-800 focus:border-brand-300 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                            />
                            <p v-if="form.errors.name" class="mt-1 text-xs text-error-600">{{ form.errors.name }}</p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Alamat Email *</label>
                            <input
                                v-model="form.email"
                                type="email"
                                required
                                placeholder="kandidat@email.com"
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-3.5 text-sm text-gray-800 focus:border-brand-300 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                            />
                            <p v-if="form.errors.email" class="mt-1 text-xs text-error-600">{{ form.errors.email }}</p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">No. HP / WhatsApp (Opsional)</label>
                            <input
                                v-model="form.phone"
                                type="text"
                                placeholder="08xxxxxxxxxx"
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-3.5 text-sm text-gray-800 focus:border-brand-300 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                            />
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Posisi yang Dilamar (Opsional)</label>
                            <input
                                v-model="form.position"
                                type="text"
                                placeholder="Contoh: Backend Engineer"
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-3.5 text-sm text-gray-800 focus:border-brand-300 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                            />
                        </div>
                    </div>
                </div>

                <!-- 2. Pilih Paket Tes -->
                <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-semibold text-gray-800 dark:text-white/90">2. Pilih Paket Psikotes</h2>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Centang modul tes yang perlu dikerjakan kandidat.</p>
                        </div>
                        <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                            <Clock class="h-3.5 w-3.5" />
                            Total {{ totalDuration }} menit
                        </span>
                    </div>

                    <p v-if="form.errors.modules" class="mt-2 text-xs text-error-600">{{ form.errors.modules }}</p>

                    <div class="mt-4 space-y-2.5">
                        <div
                            v-for="mod in availableModules"
                            :key="mod.id"
                            class="rounded-xl border p-4 transition"
                            :class="isSelected(mod.id)
                                ? 'border-brand-500 bg-brand-50/40 dark:bg-brand-500/10'
                                : 'border-gray-200 bg-white opacity-75 dark:border-gray-700 dark:bg-gray-900/30'"
                        >
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <label class="flex cursor-pointer items-center gap-3">
                                    <input
                                        type="checkbox"
                                        :checked="isSelected(mod.id)"
                                        class="h-4.5 w-4.5 rounded text-brand-500"
                                        @change="toggleModule(mod)"
                                    />
                                    <div>
                                        <div class="text-sm font-semibold text-gray-800 dark:text-white/90">{{ mod.name }}</div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400">{{ mod.description }}</div>
                                    </div>
                                </label>

                                <div v-if="getSelectedModule(mod.id)" class="flex items-center gap-2 pl-7 sm:pl-0">
                                    <div class="w-24">
                                        <label class="block text-[11px] text-gray-500">Durasi (mnt)</label>
                                        <input
                                            v-model.number="getSelectedModule(mod.id)!.duration_minutes"
                                            type="number"
                                            min="1"
                                            max="300"
                                            class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-sm tabular-nums dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                                        />
                                    </div>
                                    <div class="w-24">
                                        <label class="block text-[11px] text-gray-500">Min. Skor</label>
                                        <input
                                            v-model="getSelectedModule(mod.id)!.min_score"
                                            type="number"
                                            step="0.5"
                                            min="0"
                                            placeholder="Opsional"
                                            class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-sm tabular-nums dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. Masa Berlaku & Aturan -->
                <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03] space-y-5">
                    <div class="flex items-center gap-2">
                        <ShieldCheck class="h-5 w-5 text-brand-500" />
                        <h2 class="text-base font-semibold text-gray-800 dark:text-white/90">3. Masa Berlaku Link &amp; Pengaturan</h2>
                    </div>

                    <div>
                        <label class="mb-2 block text-xs font-semibold text-gray-600 dark:text-gray-300">Batas Waktu Link Undangan</label>
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                            <button
                                v-for="opt in [
                                    { value: '24h', label: '24 Jam' },
                                    { value: '3d', label: '3 Hari' },
                                    { value: '7d', label: '7 Hari' },
                                    { value: 'custom', label: 'Tanggal Khusus' },
                                ]"
                                :key="opt.value"
                                type="button"
                                class="flex items-center justify-center gap-1.5 rounded-xl border px-3 py-2.5 text-xs font-semibold transition"
                                :class="form.expiry_preset === opt.value
                                    ? 'border-brand-500 bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300'
                                    : 'border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300'"
                                @click="form.expiry_preset = opt.value as '24h' | '3d' | '7d' | 'custom'"
                            >
                                <CheckCircle2 v-if="form.expiry_preset === opt.value" class="h-3.5 w-3.5" />
                                <span>{{ opt.label }}</span>
                            </button>
                        </div>

                        <div v-if="form.expiry_preset === 'custom'" class="mt-3 max-w-xs">
                            <input
                                v-model="form.custom_expires_at"
                                type="datetime-local"
                                required
                                class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                            />
                            <p v-if="form.errors.custom_expires_at" class="mt-1 text-xs text-error-600">{{ form.errors.custom_expires_at }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-gray-200 p-3 dark:border-gray-700">
                            <input v-model="form.require_camera" type="checkbox" class="h-4 w-4 rounded text-brand-500" />
                            <span class="text-xs font-medium text-gray-700 dark:text-gray-300">Wajib Verifikasi Kamera</span>
                        </label>
                        <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-gray-200 p-3 dark:border-gray-700">
                            <input v-model="form.anti_tab_switch" type="checkbox" class="h-4 w-4 rounded text-brand-500" />
                            <span class="text-xs font-medium text-gray-700 dark:text-gray-300">Peringatan Pindah Tab</span>
                        </label>
                        <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-gray-200 p-3 dark:border-gray-700">
                            <input v-model="form.show_result_to_participant" type="checkbox" class="h-4 w-4 rounded text-brand-500" />
                            <span class="text-xs font-medium text-gray-700 dark:text-gray-300">Tampilkan Hasil ke Kandidat</span>
                        </label>
                    </div>
                </div>

                <!-- Dual Submit Actions -->
                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
                    <Link
                        href="/admin/invitations"
                        class="inline-flex h-11 items-center justify-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300"
                    >
                        Batal
                    </Link>
                    <button
                        type="button"
                        :disabled="form.processing"
                        class="inline-flex h-11 items-center justify-center gap-2 rounded-lg border border-indigo-300 bg-indigo-50 px-5 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-100 disabled:opacity-60 dark:border-indigo-500/40 dark:bg-indigo-500/15 dark:text-indigo-300"
                        @click="submitWith(false)"
                    >
                        <Loader2 v-if="form.processing && !form.send_email" class="h-4 w-4 animate-spin" />
                        <Link2 v-else class="h-4 w-4" />
                        <span>Buat &amp; Dapatkan Link</span>
                    </button>
                    <button
                        type="button"
                        :disabled="form.processing"
                        class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-brand-500 px-5 text-sm font-semibold text-white shadow-theme-xs transition hover:bg-brand-600 disabled:opacity-60"
                        @click="submitWith(true)"
                    >
                        <Loader2 v-if="form.processing && form.send_email" class="h-4 w-4 animate-spin" />
                        <Send v-else class="h-4 w-4" />
                        <span>Buat &amp; Kirim Email Undangan</span>
                    </button>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>
