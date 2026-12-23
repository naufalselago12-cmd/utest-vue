<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowRight, CheckCircle2, ChevronLeft, ChevronRight, Loader2, Send } from 'lucide-vue-next';
import PesertaLayout from '@/Layouts/PesertaLayout.vue';
import ExamTimer from '@/Components/Exam/ExamTimer.vue';
import FocusGuard from '@/Components/Exam/FocusGuard.vue';

interface SoalItem {
    id_soal: number;
    soal: string;
    gambar?: string | null;
    a: string;
    b: string;
    c: string;
    d: string;
}

const props = defineProps<{
    waktuMenit: number;
    nilai: {
        benar: string;
        salah: string;
        kosong: string;
        score: string;
    } | null;
    soal: SoalItem[];
}>();

const currentIndex = ref(0);
const answers = ref<Record<number, string>>({});
const wmCount = ref(0);
const remainingSec = ref(Math.max(1, props.waktuMenit) * 60);
const submitting = ref(false);
const submitError = ref<string | null>(null);

const currentSoal = computed(() => props.soal[currentIndex.value]);
const answeredCount = computed(() => Object.keys(answers.value).length);

const submitTest = async () => {
    if (submitting.value) return;
    submitting.value = true;

    const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
    const payload = new URLSearchParams();
    payload.append('jumlah', String(props.soal.length));
    props.soal.forEach((item) => {
        payload.append('id[]', String(item.id_soal));
        if (answers.value[item.id_soal]) {
            payload.append(`pilihan[${item.id_soal}]`, answers.value[item.id_soal]);
        }
    });

    submitError.value = null;
    try {
        const res = await fetch('/tes2', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrf,
            },
            body: payload,
        });

        if (!res.ok) {
            throw new Error('Gagal menyimpan jawaban.');
        }

        const elapsed = Math.max(0, props.waktuMenit * 60 - remainingSec.value);
        const h = Math.floor(elapsed / 3600);
        const m = Math.floor((elapsed % 3600) / 60);
        const s = elapsed % 60;

        router.visit(`/foto-diri?t=2&h=${h}&i=${m}&s=${s}&wm=${wmCount.value}`);
    } catch {
        submitError.value = 'Gagal mengirim jawaban Tes 1. Periksa koneksi internet Anda lalu coba lagi.';
        submitting.value = false;
    }
};
</script>

<template>
    <Head title="Tes 1 - Kemampuan Dasar" />

    <PesertaLayout title="Tes 1">
        <div v-if="nilai" class="mx-auto max-w-xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex items-center gap-2 text-emerald-700">
                <CheckCircle2 class="h-5 w-5" />
                <h2 class="text-lg font-bold">Tes 1 Sudah Dikerjakan</h2>
            </div>
            <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                <div class="rounded-xl bg-slate-50 p-3">
                    <dt class="text-slate-500">Benar</dt>
                    <dd class="font-bold text-slate-900">{{ nilai.benar }}</dd>
                </div>
                <div class="rounded-xl bg-slate-50 p-3">
                    <dt class="text-slate-500">Salah</dt>
                    <dd class="font-bold text-slate-900">{{ nilai.salah }}</dd>
                </div>
                <div class="rounded-xl bg-slate-50 p-3">
                    <dt class="text-slate-500">Kosong</dt>
                    <dd class="font-bold text-slate-900">{{ nilai.kosong }}</dd>
                </div>
                <div class="rounded-xl bg-indigo-50 p-3">
                    <dt class="text-indigo-700">Nilai</dt>
                    <dd class="font-bold text-indigo-900">{{ nilai.score }}</dd>
                </div>
            </dl>
            <div class="mt-6">
                <Link
                    href="/hasil-disc"
                    class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700"
                >
                    <span>Lihat Hasil</span>
                    <ArrowRight class="h-4 w-4" />
                </Link>
            </div>
        </div>

        <div v-else class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-5 py-3.5 shadow-sm">
                <div class="flex items-center gap-3">
                    <span class="text-sm font-semibold text-slate-800">
                        Soal {{ currentIndex + 1 }} / {{ soal.length }}
                    </span>
                    <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700">
                        Terjawab: {{ answeredCount }}
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <FocusGuard @change="(c) => (wmCount = c)" />
                    <ExamTimer
                        :initial-seconds="waktuMenit * 60"
                        @tick="(rem) => (remainingSec = rem)"
                        @expired="submitTest"
                    />
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <div v-if="currentSoal" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-8">
                    <div class="prose prose-sm max-w-none text-slate-900" v-html="currentSoal.soal" />

                    <img
                        v-if="currentSoal.gambar"
                        :src="`/assets/foto/${currentSoal.gambar}`"
                        alt="Gambar Soal"
                        class="mt-4 max-h-72 rounded-xl border border-slate-200 object-contain"
                    />

                    <div class="mt-6 space-y-2.5">
                        <label
                            v-for="opt in (['A', 'B', 'C', 'D'] as const)"
                            :key="opt"
                            :class="[
                                'flex cursor-pointer items-start gap-3 rounded-xl border p-3.5 text-sm transition',
                                answers[currentSoal.id_soal] === opt
                                    ? 'border-indigo-500 bg-indigo-50/70 text-indigo-950'
                                    : 'border-slate-200 hover:border-slate-300 hover:bg-slate-50',
                            ]"
                        >
                            <input
                                v-model="answers[currentSoal.id_soal]"
                                type="radio"
                                :name="`soal_${currentSoal.id_soal}`"
                                :value="opt"
                                class="mt-0.5 accent-indigo-600"
                            />
                            <span>
                                <strong class="mr-1.5">{{ opt }}.</strong>
                                {{ currentSoal[opt.toLowerCase() as 'a' | 'b' | 'c' | 'd'] }}
                            </span>
                        </label>
                    </div>

                    <div class="mt-6 flex items-center justify-between border-t border-slate-200 pt-4">
                        <button
                            type="button"
                            :disabled="currentIndex === 0"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-40"
                            @click="currentIndex--"
                        >
                            <ChevronLeft class="h-4 w-4" />
                            <span>Sebelumnya</span>
                        </button>

                        <button
                            v-if="currentIndex < soal.length - 1"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                            @click="currentIndex++"
                        >
                            <span>Selanjutnya</span>
                            <ChevronRight class="h-4 w-4" />
                        </button>

                        <button
                            v-else
                            type="button"
                            :disabled="submitting"
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-60"
                            @click="submitTest"
                        >
                            <Loader2 v-if="submitting" class="h-4 w-4 animate-spin" />
                            <Send v-else class="h-4 w-4" />
                            <span>Selesai &amp; Lanjut Tes 2</span>
                        </button>
                    </div>
                </div>

                <aside class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-4">
                    <h3 class="text-sm font-bold text-slate-900">Navigasi Soal</h3>
                    <div class="mt-3 grid grid-cols-5 gap-2">
                        <button
                            v-for="(item, idx) in soal"
                            :key="item.id_soal"
                            type="button"
                            :class="[
                                'rounded-lg py-2 text-xs font-semibold transition',
                                idx === currentIndex
                                    ? 'bg-indigo-600 text-white ring-2 ring-indigo-600/30'
                                    : answers[item.id_soal]
                                      ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200'
                                      : 'bg-slate-100 text-slate-700 hover:bg-slate-200',
                            ]"
                            @click="currentIndex = idx"
                        >
                            {{ idx + 1 }}
                        </button>
                    </div>

                    <p v-if="submitError" class="mt-4 text-xs font-medium text-red-600">{{ submitError }}</p>

                    <button
                        type="button"
                        :disabled="submitting"
                        class="mt-6 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-60"
                        @click="submitTest"
                    >
                        <Loader2 v-if="submitting" class="h-4 w-4 animate-spin" />
                        <Send v-else class="h-4 w-4" />
                        <span>Kirim Jawaban Tes 1</span>
                    </button>
                </aside>
            </div>
        </div>
    </PesertaLayout>
</template>
