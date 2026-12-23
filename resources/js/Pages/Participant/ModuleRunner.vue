<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import {
    AlertTriangle,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Clock,
    CloudCheck,
    Loader2,
    Send,
} from 'lucide-vue-next';

interface ModuleStateProps {
    id: number;
    code: 'tes1' | 'tes2' | 'disc' | 'papi' | string;
    name: string;
    sort_order: number;
    duration_minutes: number;
    remaining_seconds: number;
    answers: Record<string, any>;
}

const props = defineProps<{
    sessionTitle: string;
    participantName: string;
    antiTabSwitch: boolean;
    moduleState: ModuleStateProps;
    questions: any[];
}>();

const answers = ref<Record<string, any>>({ ...(props.moduleState.answers ?? {}) });
const remainingSec = ref<number>(Math.max(0, props.moduleState.remaining_seconds));
const saveState = ref<'idle' | 'saving' | 'saved'>('idle');
const submitting = ref(false);
const tabWarnings = ref(0);

// Pagination for PAPI (5 per page) and Tes 1/2 (1 per page or 5 per page)
const currentPage = ref(0);
const perPage = computed(() => (props.moduleState.code === 'papi' ? 5 : 10));
const totalPages = computed(() => Math.max(1, Math.ceil(props.questions.length / perPage.value)));
const pagedQuestions = computed(() => {
    const start = currentPage.value * perPage.value;
    return props.questions.slice(start, start + perPage.value);
});

const formattedTime = computed(() => {
    const mins = Math.floor(remainingSec.value / 60);
    const secs = remainingSec.value % 60;
    return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
});

const answeredCount = computed(() => {
    if (props.moduleState.code === 'disc') {
        return Object.values(answers.value).filter((v: any) => v && v.m && v.l).length;
    }
    return Object.values(answers.value).filter((v) => v !== null && v !== undefined && v !== '').length;
});

let autosaveTimer: ReturnType<typeof setTimeout> | null = null;
let countdownInterval: ReturnType<typeof setInterval> | null = null;

const triggerAutosave = () => {
    if (autosaveTimer) clearTimeout(autosaveTimer);
    saveState.value = 'saving';
    autosaveTimer = setTimeout(async () => {
        try {
            const csrf = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null)?.content ?? '';
            const res = await fetch(`/sesi/modul/${props.moduleState.id}/autosave`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    Accept: 'application/json',
                },
                body: JSON.stringify({ answers: answers.value }),
            });
            if (res.ok) {
                const data = await res.json();
                if (typeof data.remaining_seconds === 'number') {
                    remainingSec.value = Math.max(0, data.remaining_seconds);
                }
                saveState.value = 'saved';
            }
        } catch {
            saveState.value = 'idle';
        }
    }, 600);
};

const setSingleAnswer = (questionId: number | string, value: string) => {
    answers.value[String(questionId)] = value;
    triggerAutosave();
};

const setDiscChoice = (groupNo: number, type: 'm' | 'l', val: string, rowIdx: number) => {
    const key = String(groupNo);
    const current = { ...(answers.value[key] ?? {}) };

    if (type === 'm') {
        if (current.l_idx === rowIdx) {
            delete current.l;
            delete current.l_idx;
        }
        current.m = val;
        current.m_idx = rowIdx;
    } else {
        if (current.m_idx === rowIdx) {
            delete current.m;
            delete current.m_idx;
        }
        current.l = val;
        current.l_idx = rowIdx;
    }

    answers.value[key] = current;
    triggerAutosave();
};

const submitModule = (timedOut = false) => {
    if (submitting.value) return;

    if (!timedOut && answeredCount.value < props.questions.length) {
        const remaining = props.questions.length - answeredCount.value;
        const ok = window.confirm(`Masih ada ${remaining} soal belum dijawab. Yakin ingin mengumpulkan subtes ini?`);
        if (!ok) return;
    }

    submitting.value = true;
    router.post(`/sesi/modul/${props.moduleState.id}/submit`, {
        answers: answers.value,
        timed_out: timedOut,
    });
};

const handleVisibilityChange = () => {
    if (props.antiTabSwitch && document.hidden) {
        tabWarnings.value++;
    }
};

onMounted(() => {
    countdownInterval = setInterval(() => {
        if (remainingSec.value <= 1) {
            remainingSec.value = 0;
            if (countdownInterval) clearInterval(countdownInterval);
            submitModule(true);
            return;
        }
        remainingSec.value--;
    }, 1000);

    document.addEventListener('visibilitychange', handleVisibilityChange);
});

onBeforeUnmount(() => {
    if (countdownInterval) clearInterval(countdownInterval);
    if (autosaveTimer) clearTimeout(autosaveTimer);
    document.removeEventListener('visibilitychange', handleVisibilityChange);
});
</script>

<template>
    <Head :title="moduleState.name" />

    <div class="min-h-screen bg-slate-50 pb-20">
        <!-- Sticky Top Header -->
        <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur-xs">
            <div class="mx-auto flex max-w-4xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6">
                <div>
                    <div class="text-[11px] font-semibold text-indigo-600">{{ sessionTitle }} • {{ participantName }}</div>
                    <h1 class="text-sm font-bold text-slate-900 sm:text-base">{{ moduleState.name }}</h1>
                </div>

                <div class="flex items-center gap-3">
                    <span class="hidden items-center gap-1 text-xs text-slate-500 sm:inline-flex">
                        <CloudCheck v-if="saveState === 'saved'" class="h-3.5 w-3.5 text-emerald-600" />
                        <Loader2 v-else-if="saveState === 'saving'" class="h-3.5 w-3.5 animate-spin text-indigo-500" />
                        <span>{{ saveState === 'saving' ? 'Menyimpan...' : saveState === 'saved' ? 'Tersimpan' : '' }}</span>
                    </span>

                    <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 tabular-nums">
                        {{ answeredCount }} / {{ questions.length }}
                    </span>

                    <div
                        class="inline-flex items-center gap-1.5 rounded-xl px-3 py-1.5 font-mono text-sm font-bold tabular-nums"
                        :class="remainingSec <= 60 ? 'bg-red-100 text-red-700 animate-pulse' : 'bg-indigo-50 text-indigo-700'"
                    >
                        <Clock class="h-4 w-4" />
                        <span>{{ formattedTime }}</span>
                    </div>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-4xl space-y-5 px-4 pt-6 sm:px-6">
            <!-- Anti Tab-Switch Warning -->
            <div
                v-if="antiTabSwitch && tabWarnings > 0"
                class="flex items-center gap-2.5 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs font-medium text-amber-800"
            >
                <AlertTriangle class="h-4 w-4 shrink-0 text-amber-600" />
                <span>Peringatan: Terdeteksi berpindah tab/jendela sebanyak {{ tabWarnings }} kali. Tetap fokus pada halaman pengerjaan.</span>
            </div>

            <!-- Empty Question Bank Fallback -->
            <div v-if="questions.length === 0" class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
                Belum ada soal aktif pada modul ini. Anda dapat langsung mengumpulkan subtes ini.
            </div>

            <!-- TES 1 & TES 2 -->
            <template v-else-if="moduleState.code === 'tes1' || moduleState.code === 'tes2'">
                <div
                    v-for="(q, idx) in pagedQuestions"
                    :key="q.id_soal"
                    class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-4"
                >
                    <div class="flex items-start gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-xs font-bold text-indigo-700">
                            {{ currentPage * perPage + idx + 1 }}
                        </span>
                        <div class="flex-1 space-y-3">
                            <div class="text-sm font-medium leading-relaxed text-slate-800 whitespace-pre-line">{{ q.soal }}</div>
                            <img
                                v-if="q.gambar"
                                :src="`/assets/img/${q.gambar}`"
                                alt="Gambar soal"
                                class="max-h-56 rounded-lg border border-slate-200"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <button
                            v-for="opt in (moduleState.code === 'tes1' ? ['a', 'b', 'c', 'd'] : ['a', 'b', 'c'])"
                            :key="opt"
                            type="button"
                            class="flex items-start gap-2.5 rounded-xl border px-3.5 py-2.5 text-left text-sm transition"
                            :class="answers[String(q.id_soal)] === opt
                                ? 'border-indigo-600 bg-indigo-50/70 font-medium text-indigo-900 ring-1 ring-indigo-500'
                                : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-50'"
                            @click="setSingleAnswer(q.id_soal, opt)"
                        >
                            <span
                                class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold uppercase"
                                :class="answers[String(q.id_soal)] === opt ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600'"
                            >
                                {{ opt }}
                            </span>
                            <span>{{ q[opt] }}</span>
                        </button>
                    </div>
                </div>
            </template>

            <!-- DISC -->
            <template v-else-if="moduleState.code === 'disc'">
                <div class="rounded-xl border border-indigo-200 bg-indigo-50/60 px-4 py-3 text-xs text-indigo-900">
                    Untuk setiap nomor, pilih satu pernyataan yang <strong>Paling Sesuai (P)</strong> dan satu pernyataan yang <strong>Kurang Sesuai (K)</strong> dengan diri Anda.
                </div>

                <div
                    v-for="group in pagedQuestions"
                    :key="group.no"
                    class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs"
                >
                    <div class="mb-3 flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Nomor {{ group.no }}</span>
                        <CheckCircle2
                            v-if="answers[String(group.no)]?.m && answers[String(group.no)]?.l"
                            class="h-4 w-4 text-emerald-600"
                        />
                    </div>
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-slate-100 text-xs text-slate-500">
                                <th class="pb-2 text-left font-medium">Pernyataan</th>
                                <th class="w-16 pb-2 text-center font-semibold text-emerald-700">P (Most)</th>
                                <th class="w-16 pb-2 text-center font-semibold text-rose-700">K (Least)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="(row, rIdx) in group.items" :key="rIdx">
                                <td class="py-2.5 pr-3 text-slate-700">{{ row.term }}</td>
                                <td class="py-2.5 text-center">
                                    <input
                                        type="radio"
                                        :name="`disc_m_${group.no}`"
                                        :checked="answers[String(group.no)]?.m_idx === rIdx"
                                        class="h-4 w-4 accent-emerald-600"
                                        @change="setDiscChoice(group.no, 'm', row.most, rIdx)"
                                    />
                                </td>
                                <td class="py-2.5 text-center">
                                    <input
                                        type="radio"
                                        :name="`disc_l_${group.no}`"
                                        :checked="answers[String(group.no)]?.l_idx === rIdx"
                                        class="h-4 w-4 accent-rose-600"
                                        @change="setDiscChoice(group.no, 'l', row.least, rIdx)"
                                    />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </template>

            <!-- PAPI -->
            <template v-else-if="moduleState.code === 'papi'">
                <div class="rounded-xl border border-indigo-200 bg-indigo-50/60 px-4 py-3 text-xs text-indigo-900">
                    Pilih salah satu pernyataan dari setiap pasangan yang paling menggambarkan diri Anda.
                </div>

                <div
                    v-for="(q, idx) in pagedQuestions"
                    :key="q.id"
                    class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-3"
                >
                    <div class="text-xs font-bold text-indigo-600">Pasangan {{ currentPage * perPage + idx + 1 }}</div>
                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        <button
                            type="button"
                            class="rounded-xl border p-3.5 text-left text-sm transition"
                            :class="answers[String(q.id)] === q.value1
                                ? 'border-indigo-600 bg-indigo-50 font-medium text-indigo-900 ring-1 ring-indigo-500'
                                : 'border-slate-200 text-slate-700 hover:bg-slate-50'"
                            @click="setSingleAnswer(q.id, q.value1)"
                        >
                            {{ q.question1 }}
                        </button>
                        <button
                            type="button"
                            class="rounded-xl border p-3.5 text-left text-sm transition"
                            :class="answers[String(q.id)] === q.value2
                                ? 'border-indigo-600 bg-indigo-50 font-medium text-indigo-900 ring-1 ring-indigo-500'
                                : 'border-slate-200 text-slate-700 hover:bg-slate-50'"
                            @click="setSingleAnswer(q.id, q.value2)"
                        >
                            {{ q.question2 }}
                        </button>
                    </div>
                </div>
            </template>

            <!-- Pagination & Submit Controls -->
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
                <div class="flex items-center gap-2">
                    <button
                        v-if="totalPages > 1"
                        type="button"
                        :disabled="currentPage === 0"
                        class="inline-flex items-center gap-1 rounded-xl border border-slate-300 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-40"
                        @click="currentPage--"
                    >
                        <ChevronLeft class="h-4 w-4" />
                        <span>Sebelumnya</span>
                    </button>
                    <span v-if="totalPages > 1" class="text-xs font-medium text-slate-500">
                        Halaman {{ currentPage + 1 }} / {{ totalPages }}
                    </span>
                    <button
                        v-if="totalPages > 1 && currentPage < totalPages - 1"
                        type="button"
                        class="inline-flex items-center gap-1 rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-800"
                        @click="currentPage++"
                    >
                        <span>Berikutnya</span>
                        <ChevronRight class="h-4 w-4" />
                    </button>
                </div>

                <button
                    type="button"
                    :disabled="submitting"
                    class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:opacity-60"
                    @click="submitModule(false)"
                >
                    <Loader2 v-if="submitting" class="h-4 w-4 animate-spin" />
                    <Send v-else class="h-4 w-4" />
                    <span>Selesai &amp; Kumpulkan Subtes</span>
                </button>
            </div>
        </main>
    </div>
</template>
