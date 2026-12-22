<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Loader2, Send } from 'lucide-vue-next';
import PesertaLayout from '@/Layouts/PesertaLayout.vue';
import ExamTimer from '@/Components/Exam/ExamTimer.vue';
import FocusGuard from '@/Components/Exam/FocusGuard.vue';

interface DiscRow {
    no: number;
    term: string;
    most: string;
    least: string;
}

const props = defineProps<{
    cekF: number;
    waktuMenit: number;
    groups: DiscRow[][];
}>();

const selectedMost = ref<Record<number, { rowIdx: number; val: string }>>({});
const selectedLeast = ref<Record<number, { rowIdx: number; val: string }>>({});
const wmCount = ref(0);
const remainingSec = ref(Math.max(1, props.waktuMenit) * 60);
const submitting = ref(false);
const errorMsg = ref<string | null>(null);

onMounted(() => {
    if (props.cekF > 0) {
        router.visit('/foto-diri?t=4');
    }
});

const completedCount = computed(() => {
    let count = 0;
    for (let g = 0; g < props.groups.length; g++) {
        if (selectedMost.value[g] && selectedLeast.value[g]) {
            count++;
        }
    }
    return count;
});

const pickMost = (groupIdx: number, rowIdx: number, val: string) => {
    if (selectedLeast.value[groupIdx]?.rowIdx === rowIdx) {
        delete selectedLeast.value[groupIdx];
    }
    selectedMost.value[groupIdx] = { rowIdx, val };
};

const pickLeast = (groupIdx: number, rowIdx: number, val: string) => {
    if (selectedMost.value[groupIdx]?.rowIdx === rowIdx) {
        delete selectedMost.value[groupIdx];
    }
    selectedLeast.value[groupIdx] = { rowIdx, val };
};

const submitDisc = async (force = false) => {
    if (submitting.value) return;
    if (!force && completedCount.value < props.groups.length) {
        errorMsg.value = `Lengkapi semua kelompok (${completedCount.value}/${props.groups.length} selesai).`;
        return;
    }

    errorMsg.value = null;
    submitting.value = true;

    const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
    const payload = new URLSearchParams();
    props.groups.forEach((_, gIdx) => {
        if (selectedMost.value[gIdx]) {
            payload.append(`m[${gIdx + 1}]`, selectedMost.value[gIdx].val);
        }
        if (selectedLeast.value[gIdx]) {
            payload.append(`l[${gIdx + 1}]`, selectedLeast.value[gIdx].val);
        }
    });

    await fetch('/saveDisc', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-CSRF-TOKEN': csrf,
        },
        body: payload,
    });

    const elapsed = Math.max(0, props.waktuMenit * 60 - remainingSec.value);
    const h = Math.floor(elapsed / 3600);
    const m = Math.floor((elapsed % 3600) / 60);
    const s = elapsed % 60;

    router.visit(`/foto-diri?t=4&h=${h}&i=${m}&s=${s}&wm=${wmCount.value}`);
};
</script>

<template>
    <Head title="Tes 3 - DISC" />

    <PesertaLayout title="Tes 3 (DISC)">
        <div class="space-y-5">
            <div class="sticky top-16 z-20 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white/95 px-5 py-3.5 shadow-sm backdrop-blur">
                <div>
                    <p class="text-sm font-bold text-slate-900">Tes Kepribadian DISC</p>
                    <p class="text-xs text-slate-500">
                        Pilih 1 paling menggambarkan (M) dan 1 paling tidak menggambarkan (L) di tiap kelompok ({{ completedCount }}/{{ groups.length }}).
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <FocusGuard @change="(c) => (wmCount = c)" />
                    <ExamTimer
                        :initial-seconds="waktuMenit * 60"
                        @tick="(rem) => (remainingSec = rem)"
                        @expired="submitDisc(true)"
                    />
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div
                    v-for="(group, gIdx) in groups"
                    :key="gIdx"
                    class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"
                >
                    <div class="mb-2 flex items-center justify-between text-xs font-semibold text-slate-500">
                        <span>Kelompok {{ gIdx + 1 }}</span>
                        <div class="flex gap-6 pr-2">
                            <span class="text-indigo-700">M</span>
                            <span class="text-rose-700">L</span>
                        </div>
                    </div>

                    <div class="divide-y divide-slate-100">
                        <div
                            v-for="(row, rIdx) in group"
                            :key="rIdx"
                            class="flex items-center justify-between gap-3 py-2 text-sm"
                        >
                            <span class="text-slate-800">{{ row.term }}</span>
                            <div class="flex shrink-0 items-center gap-5 pr-1">
                                <input
                                    type="radio"
                                    :name="`m_${gIdx}`"
                                    :checked="selectedMost[gIdx]?.rowIdx === rIdx"
                                    class="h-4 w-4 accent-indigo-600"
                                    @change="pickMost(gIdx, rIdx, row.most)"
                                />
                                <input
                                    type="radio"
                                    :name="`l_${gIdx}`"
                                    :checked="selectedLeast[gIdx]?.rowIdx === rIdx"
                                    class="h-4 w-4 accent-rose-600"
                                    @change="pickLeast(gIdx, rIdx, row.least)"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex flex-col items-end gap-2 pt-2">
                <p v-if="errorMsg" class="text-sm font-medium text-red-600">{{ errorMsg }}</p>
                <button
                    type="button"
                    :disabled="submitting"
                    class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 disabled:opacity-60"
                    @click="submitDisc(false)"
                >
                    <Loader2 v-if="submitting" class="h-4 w-4 animate-spin" />
                    <Send v-else class="h-4 w-4" />
                    <span>Simpan &amp; Lanjut Tes PAPI</span>
                </button>
            </div>
        </div>
    </PesertaLayout>
</template>
