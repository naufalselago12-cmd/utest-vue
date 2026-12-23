<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { CheckCircle2 } from 'lucide-vue-next';

interface ModuleSummary {
    name: string | null;
    code: string | null;
    score: number | null;
    passed: boolean | null;
    summary: Record<string, any>;
}

defineProps<{
    sessionTitle: string;
    participantName: string;
    submittedAt: string | null;
    showResult: boolean;
    moduleSummaries?: ModuleSummary[];
}>();

const formatDateTime = (iso: string | null): string => {
    if (!iso) return '-';
    return new Date(iso).toLocaleString('id-ID', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};
</script>

<template>
    <Head title="Psikotes Selesai" />

    <div class="flex min-h-screen items-center justify-center bg-slate-50 px-4 py-10">
        <div class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-xs space-y-5">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                <CheckCircle2 class="h-8 w-8" />
            </div>
            <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600">{{ sessionTitle }}</p>
            <h1 class="text-2xl font-bold text-slate-900">Terima Kasih, {{ participantName }}!</h1>
            <p class="text-sm text-slate-600">
                Seluruh jawaban psikotes Anda telah berhasil disimpan dan dikirim pada
                <strong>{{ formatDateTime(submittedAt) }}</strong>.
            </p>

            <div v-if="showResult && moduleSummaries && moduleSummaries.length > 0" class="space-y-2 text-left">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Ringkasan Hasil Anda</div>
                <div
                    v-for="(mod, idx) in moduleSummaries"
                    :key="idx"
                    class="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm"
                >
                    <span class="font-medium text-slate-800">{{ mod.name }}</span>
                    <span v-if="mod.code === 'disc'" class="font-bold text-indigo-700">
                        {{ mod.summary.dominant_key }} ({{ mod.summary.dominant_name }})
                    </span>
                    <span v-else-if="mod.score !== null" class="font-bold text-indigo-700 tabular-nums">
                        Skor: {{ mod.score }}
                    </span>
                    <span v-else class="text-xs font-medium text-emerald-700">Tercatat</span>
                </div>
            </div>

            <p class="rounded-xl bg-slate-50 p-4 text-xs text-slate-500">
                Tim HR akan meninjau hasil psikotes Anda dan menghubungi Anda untuk tahapan selanjutnya. Anda dapat menutup halaman ini.
            </p>
        </div>
    </div>
</template>
