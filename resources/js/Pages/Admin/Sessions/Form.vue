<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowLeft,
    ArrowUp,
    KeyRound,
    Layers,
    Loader2,
    Mail,
    Plus,
    Save,
    ShieldCheck,
    Trash2,
} from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';

interface AvailableModule {
    id: number;
    code: string;
    name: string;
    description: string | null;
    default_duration_minutes: number;
}

interface SessionModuleItem {
    test_module_id: number;
    duration_minutes: number;
    min_score: string;
}

interface SessionRules {
    require_camera: boolean;
    anti_tab_switch: boolean;
    show_result_to_participant: boolean;
    instructions: string;
    consent_text: string;
}

interface ExistingSession {
    id: number;
    title: string;
    description: string | null;
    access_method: 'invitation' | 'code';
    access_code: string | null;
    quota: number | null;
    invitee_name?: string;
    invitee_email?: string;
    invitee_phone?: string;
    starts_at: string | null;
    ends_at: string | null;
    status: string;
    rules: SessionRules;
    attempts_count: number;
    modules: SessionModuleItem[];
}

const props = defineProps<{
    session: ExistingSession | null;
    availableModules: AvailableModule[];
    defaultRules: SessionRules;
}>();

const isEdit = computed(() => props.session !== null);
const hasAttempts = computed(() => (props.session?.attempts_count ?? 0) > 0);

const defaultStart = () => {
    const d = new Date();
    d.setMinutes(0, 0, 0);
    return new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
};

const defaultEnd = () => {
    const d = new Date();
    d.setDate(d.getDate() + 3);
    d.setHours(23, 59, 0, 0);
    return new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
};

const form = useForm({
    title: props.session?.title ?? '',
    description: props.session?.description ?? '',
    access_method: 'code' as 'code',
    access_code: props.session?.access_code ?? '',
    quota: props.session?.quota ?? 50,
    starts_at: props.session?.starts_at ?? defaultStart(),
    ends_at: props.session?.ends_at ?? defaultEnd(),
    rules: {
        require_camera: props.session?.rules?.require_camera ?? props.defaultRules.require_camera,
        anti_tab_switch: props.session?.rules?.anti_tab_switch ?? props.defaultRules.anti_tab_switch,
        show_result_to_participant:
            props.session?.rules?.show_result_to_participant ?? props.defaultRules.show_result_to_participant,
        instructions: props.session?.rules?.instructions ?? props.defaultRules.instructions,
        consent_text: props.session?.rules?.consent_text ?? props.defaultRules.consent_text,
    },
    modules: (props.session?.modules ?? []) as SessionModuleItem[],
});

const selectedModuleIds = computed(() => new Set(form.modules.map((m) => m.test_module_id)));

const unselectedModules = computed(() =>
    props.availableModules.filter((m) => !selectedModuleIds.value.has(m.id)),
);

const moduleById = (id: number): AvailableModule | undefined =>
    props.availableModules.find((m) => m.id === id);

const addModule = (mod: AvailableModule) => {
    form.modules.push({
        test_module_id: mod.id,
        duration_minutes: mod.default_duration_minutes,
        min_score: '',
    });
};

const removeModule = (index: number) => {
    form.modules.splice(index, 1);
};

const moveModule = (index: number, direction: -1 | 1) => {
    const target = index + direction;
    if (target < 0 || target >= form.modules.length) return;
    const copy = [...form.modules];
    const [moved] = copy.splice(index, 1);
    copy.splice(target, 0, moved);
    form.modules = copy;
};

const totalDuration = computed(() =>
    form.modules.reduce((acc, m) => acc + (Number(m.duration_minutes) || 0), 0),
);

const submit = () => {
    if (isEdit.value && props.session) {
        form.put(`/admin/sessions/${props.session.id}`);
    } else {
        form.post('/admin/sessions');
    }
};
</script>

<template>
    <Head :title="isEdit ? 'Edit Sesi Psikotes' : 'Buat Sesi Psikotes'" />

    <AdminLayout :title="isEdit ? 'Edit Sesi Psikotes' : 'Buat Sesi Psikotes'">
        <div class="mx-auto max-w-4xl space-y-6">
            <div class="flex items-center justify-between">
                <Link
                    href="/admin/sessions"
                    class="inline-flex items-center gap-1.5 text-sm font-medium text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white"
                >
                    <ArrowLeft class="h-4 w-4" />
                    <span>Kembali ke Daftar Sesi</span>
                </Link>
            </div>

            <form class="space-y-6" @submit.prevent="submit">
                <!-- 1. Informasi & Jadwal -->
                <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                    <h2 class="text-base font-semibold text-gray-800 dark:text-white/90">1. Informasi &amp; Jadwal Sesi</h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Tentukan nama batch rekrutmen dan rentang waktu pengerjaan.</p>

                    <div class="mt-5 space-y-4">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Judul Sesi</label>
                            <input
                                v-model="form.title"
                                type="text"
                                required
                                placeholder="Contoh: Rekrutmen Staff Finance Batch Q1"
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-3.5 text-sm text-gray-800 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                            />
                            <p v-if="form.errors.title" class="mt-1 text-xs text-error-600">{{ form.errors.title }}</p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Deskripsi (Opsional)</label>
                            <textarea
                                v-model="form.description"
                                rows="2"
                                placeholder="Catatan internal HR mengenai sesi ini..."
                                class="w-full rounded-lg border border-gray-300 bg-transparent px-3.5 py-2.5 text-sm text-gray-800 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                            />
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Waktu Mulai</label>
                                <input
                                    v-model="form.starts_at"
                                    type="datetime-local"
                                    required
                                    class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-3.5 text-sm text-gray-800 focus:border-brand-300 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                                />
                                <p v-if="form.errors.starts_at" class="mt-1 text-xs text-error-600">{{ form.errors.starts_at }}</p>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Waktu Berakhir</label>
                                <input
                                    v-model="form.ends_at"
                                    type="datetime-local"
                                    required
                                    class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-3.5 text-sm text-gray-800 focus:border-brand-300 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                                />
                                <p v-if="form.errors.ends_at" class="mt-1 text-xs text-error-600">{{ form.errors.ends_at }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Kode Akses & Kuota (By Code) -->
                <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-300">
                            <KeyRound class="h-5 w-5" />
                        </div>
                        <div>
                            <h2 class="text-base font-semibold text-gray-800 dark:text-white/90">2. Kode Akses &amp; Kuota Peserta</h2>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                Peserta akan masuk menggunakan kode sesi ini di halaman <code>/akses</code>. Untuk mengundang 1 kandidat personal, gunakan menu <strong>Undang Kandidat</strong>.
                            </p>
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-4 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-900/40 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Kode Sesi (Opsional)</label>
                            <input
                                v-model="form.access_code"
                                type="text"
                                placeholder="Kosongkan untuk generate otomatis"
                                class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 font-mono text-sm uppercase dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                            />
                            <p v-if="form.errors.access_code" class="mt-1 text-xs text-error-600">{{ form.errors.access_code }}</p>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Kuota Peserta *</label>
                            <input
                                v-model.number="form.quota"
                                type="number"
                                min="1"
                                required
                                class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm tabular-nums dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                            />
                            <p v-if="form.errors.quota" class="mt-1 text-xs text-error-600">{{ form.errors.quota }}</p>
                        </div>
                    </div>
                </div>

                <!-- 3. Paket Tes -->
                <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-semibold text-gray-800 dark:text-white/90">3. Paket Tes &amp; Urutan Pengerjaan</h2>
                            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                Pilih modul psikotes, atur urutan, durasi (menit), dan nilai minimum kelulusan (opsional).
                            </p>
                        </div>
                        <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                            Total Durasi: {{ totalDuration }} menit
                        </span>
                    </div>

                    <p v-if="form.errors.modules" class="mt-3 text-xs text-error-600">{{ form.errors.modules }}</p>

                    <!-- Selected Modules -->
                    <div class="mt-4 space-y-2.5">
                        <div
                            v-for="(item, index) in form.modules"
                            :key="item.test_module_id"
                            class="flex flex-col gap-3 rounded-xl border border-gray-200 bg-gray-50/70 p-3.5 dark:border-gray-800 dark:bg-gray-900/40 sm:flex-row sm:items-center"
                        >
                            <div class="flex items-center gap-2.5 sm:flex-1">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-brand-500 text-xs font-bold text-white">
                                    {{ index + 1 }}
                                </span>
                                <div class="min-w-0">
                                    <div class="truncate text-sm font-semibold text-gray-800 dark:text-white/90">
                                        {{ moduleById(item.test_module_id)?.name ?? `Modul #${item.test_module_id}` }}
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        Kode: {{ moduleById(item.test_module_id)?.code }}
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <div class="w-24">
                                    <label class="block text-[11px] text-gray-500">Durasi (mnt)</label>
                                    <input
                                        v-model.number="item.duration_minutes"
                                        type="number"
                                        min="1"
                                        max="300"
                                        required
                                        class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-sm tabular-nums dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                                    />
                                </div>
                                <div class="w-28">
                                    <label class="block text-[11px] text-gray-500">Min. Skor</label>
                                    <input
                                        v-model="item.min_score"
                                        type="number"
                                        step="0.5"
                                        min="0"
                                        placeholder="Opsional"
                                        class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-sm tabular-nums dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                                    />
                                </div>
                                <div class="flex items-center gap-1 pt-4">
                                    <button
                                        type="button"
                                        :disabled="index === 0"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 text-gray-600 hover:bg-white disabled:opacity-40 dark:border-gray-700 dark:text-gray-300"
                                        @click="moveModule(index, -1)"
                                    >
                                        <ArrowUp class="h-3.5 w-3.5" />
                                    </button>
                                    <button
                                        type="button"
                                        :disabled="index === form.modules.length - 1"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 text-gray-600 hover:bg-white disabled:opacity-40 dark:border-gray-700 dark:text-gray-300"
                                        @click="moveModule(index, 1)"
                                    >
                                        <ArrowDown class="h-3.5 w-3.5" />
                                    </button>
                                    <button
                                        v-if="!hasAttempts"
                                        type="button"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 text-error-600 hover:bg-error-50 dark:border-gray-700 dark:text-error-400"
                                        @click="removeModule(index)"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div
                            v-if="form.modules.length === 0"
                            class="rounded-xl border border-dashed border-gray-300 py-8 text-center text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400"
                        >
                            Belum ada modul dipilih. Klik modul di bawah untuk menambahkan ke paket tes.
                        </div>
                    </div>

                    <!-- Available Modules Picker -->
                    <div v-if="unselectedModules.length > 0" class="mt-4">
                        <p class="mb-2 text-xs font-medium text-gray-500 dark:text-gray-400">Tambah Modul ke Paket:</p>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="mod in unselectedModules"
                                :key="mod.id"
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-medium text-gray-700 transition hover:border-brand-400 hover:text-brand-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                                @click="addModule(mod)"
                            >
                                <Plus class="h-3.5 w-3.5 text-brand-500" />
                                <span>{{ mod.name }}</span>
                                <span class="text-gray-400">({{ mod.default_duration_minutes }}m)</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- 4. Aturan Pengerjaan -->
                <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                    <div class="flex items-center gap-2">
                        <ShieldCheck class="h-5 w-5 text-brand-500" />
                        <h2 class="text-base font-semibold text-gray-800 dark:text-white/90">4. Aturan &amp; Persetujuan Pengerjaan</h2>
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-gray-200 p-3.5 dark:border-gray-700">
                            <input v-model="form.rules.require_camera" type="checkbox" class="h-4 w-4 rounded text-brand-500" />
                            <span class="text-sm text-gray-700 dark:text-gray-300">Wajib Verifikasi Kamera</span>
                        </label>
                        <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-gray-200 p-3.5 dark:border-gray-700">
                            <input v-model="form.rules.anti_tab_switch" type="checkbox" class="h-4 w-4 rounded text-brand-500" />
                            <span class="text-sm text-gray-700 dark:text-gray-300">Peringatan Pindah Tab</span>
                        </label>
                        <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-gray-200 p-3.5 dark:border-gray-700">
                            <input v-model="form.rules.show_result_to_participant" type="checkbox" class="h-4 w-4 rounded text-brand-500" />
                            <span class="text-sm text-gray-700 dark:text-gray-300">Tampilkan Hasil ke Peserta</span>
                        </label>
                    </div>

                    <div class="mt-4 space-y-4">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Instruksi Pengerjaan</label>
                            <textarea
                                v-model="form.rules.instructions"
                                rows="4"
                                class="w-full rounded-lg border border-gray-300 bg-transparent px-3.5 py-2.5 text-sm text-gray-800 focus:border-brand-300 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Teks Persetujuan Peserta (Consent)</label>
                            <textarea
                                v-model="form.rules.consent_text"
                                rows="2"
                                class="w-full rounded-lg border border-gray-300 bg-transparent px-3.5 py-2.5 text-sm text-gray-800 focus:border-brand-300 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                            />
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex items-center justify-end gap-3">
                    <Link
                        href="/admin/sessions"
                        class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600 disabled:opacity-60"
                    >
                        <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
                        <Save v-else class="h-4 w-4" />
                        <span>{{ isEdit ? 'Simpan Perubahan' : 'Buat Sesi Psikotes' }}</span>
                    </button>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>
