<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Loader2, Send } from 'lucide-vue-next';
import PesertaLayout from '@/Layouts/PesertaLayout.vue';
import ExamTimer from '@/Components/Exam/ExamTimer.vue';
import FocusGuard from '@/Components/Exam/FocusGuard.vue';

interface PapiItem {
    id: number;
    question1: string;
    question2: string;
    value1: string;
    value2: string;
}

const props = defineProps<{
    cekF: number;
    waktuMenit: number;
    questions: PapiItem[];
    numPerPage: number;
}>();

const currentPage = ref(0);
const answers = ref<Record<number, string>>({});
const wmCount = ref(0);
const submitting = ref(false);
const errorMsg = ref<string | null>(null);

onMounted(() => {
    if (props.cekF > 0) {
        router.visit('/jawaban');
    }
});

const totalPages = computed(() => Math.max(1, Math.ceil(props.questions.length / props.numPerPage)));

const pageQuestions = computed(() => {
    const start = currentPage.value * props.numPerPage;
    return props.questions.slice(start, start + props.numPerPage);
});

const answeredCount = computed(() => Object.keys(answers.value).length);

const isCurrentPageComplete = computed(() =>
    pageQuestions.value.every((q) => Boolean(answers.value[q.id])),
);

const submitPapi = async (force = false) => {
    if (submitting.value) return;
    if (!force && answeredCount.value < props.questions.length) {
        errorMsg.value = `Masih ada pernyataan yang belum dipilih (${answeredCount.value}/${props.questions.length}).`;
        return;
    }

    errorMsg.value = null;
    submitting.value = true;

    const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
    const payload = new URLSearchParams();
    props.questions.forEach((q) => {
        if (answers.value[q.id]) {
            payload.append(`d[${q.id}]`, answers.value[q.id]);
        }
    });

    await fetch('/savePapi', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-CSRF-TOKEN': csrf,
        },
        body: payload,
    });

    router.visit(`/jawaban?wm=${wmCount.value}`);
};
</script>

<template>
    <Head title="Tes 4 - PAPI Kostick" />

    <PesertaLayout title="Tes 4 (PAPI Kostick)">
        <div class="mx-auto max-w-3xl space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-5 py-3.5 shadow-sm">
                <div>
                    <p class="text-sm font-bold text-slate-900">Halaman {{ currentPage + 1 }} / {{ totalPages }}</p>
                    <p class="text-xs text-slate-500">Terjawab: {{ answeredCount }} / {{ questions.length }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <FocusGuard @change="(c) => (wmCount = c)" />
                    <ExamTimer :initial-seconds="waktuMenit * 60" @expired="submitPapi(true)" />
                </div>
            </div>

            <div class="space-y-4">
                <div
                    v-for="(q, idx) in pageQuestions"
                    :key="q.id"
                    class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
                >
                    <p class="mb-3 text-xs font-semibold text-slate-500">
                        Nomor {{ currentPage * numPerPage + idx + 1 }}
                    </p>
                    <div class="space-y-2.5">
                        <label
                            :class="[
                                'flex cursor-pointer items-start gap-3 rounded-xl border p-3.5 text-sm transition',
                                answers[q.id] === q.value1
                                    ? 'border-indigo-500 bg-indigo-50/70 text-indigo-950'
                                    : 'border-slate-200 hover:bg-slate-50',
                            ]"
                        >
                            <input
                                v-model="answers[q.id]"
                                type="radio"
                                :name="`papi_${q.id}`"
                                :value="q.value1"
                                class="mt-0.5 accent-indigo-600"
                            />
                            <span>{{ q.question1 }}</span>
                        </label>
                        <label
                            :class="[
                                'flex cursor-pointer items-start gap-3 rounded-xl border p-3.5 text-sm transition',
                                answers[q.id] === q.value2
                                    ? 'border-indigo-500 bg-indigo-50/70 text-indigo-950'
                                    : 'border-slate-200 hover:bg-slate-50',
                            ]"
                        >
                            <input
                                v-model="answers[q.id]"
                                type="radio"
                                :name="`papi_${q.id}`"
                                :value="q.value2"
                                class="mt-0.5 accent-indigo-600"
                            />
                            <span>{{ q.question2 }}</span>
                        </label>
                    </div>
                </div>
            </div>

            <p v-if="errorMsg" class="text-right text-sm font-medium text-red-600">{{ errorMsg }}</p>

            <div class="flex items-center justify-between pt-2">
                <button
                    type="button"
                    :disabled="currentPage === 0"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-40"
                    @click="currentPage--"
                >
                    <ChevronLeft class="h-4 w-4" />
                    <span>Kembali</span>
                </button>

                <button
                    v-if="currentPage < totalPages - 1"
                    type="button"
                    :disabled="!isCurrentPageComplete"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-40"
                    @click="currentPage++"
                >
                    <span>Selanjutnya</span>
                    <ChevronRight class="h-4 w-4" />
                </button>

                <button
                    v-else
                    type="button"
                    :disabled="submitting || !isCurrentPageComplete"
                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-40"
                    @click="submitPapi(false)"
                >
                    <Loader2 v-if="submitting" class="h-4 w-4 animate-spin" />
                    <Send v-else class="h-4 w-4" />
                    <span>Selesai &amp; Kirim</span>
                </button>
            </div>
        </div>
    </PesertaLayout>
</template>
