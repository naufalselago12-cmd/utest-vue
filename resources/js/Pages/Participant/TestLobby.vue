<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { CheckCircle2, Clock, Lock, Play, RotateCw } from 'lucide-vue-next';

interface LobbyModule {
    id: number;
    sort_order: number;
    code: string | null;
    name: string | null;
    duration_minutes: number;
    status: 'pending' | 'in_progress' | 'completed' | 'timed_out';
    status_label: string;
}

const props = defineProps<{
    sessionTitle: string;
    participantName: string;
    attemptStatus: string;
    modules: LobbyModule[];
}>();

const finishedCount = computed(
    () => props.modules.filter((m) => m.status === 'completed' || m.status === 'timed_out').length,
);

const nextActionableId = computed(() => {
    const inProgress = props.modules.find((m) => m.status === 'in_progress');
    if (inProgress) return inProgress.id;
    const firstPending = props.modules.find((m) => m.status === 'pending');
    return firstPending?.id ?? null;
});

const startModule = (id: number) => {
    router.post(`/sesi/modul/${id}/mulai`);
};
</script>

<template>
    <Head title="Ruang Pengerjaan Psikotes" />

    <div class="min-h-screen bg-slate-50 px-4 py-8 sm:px-6">
        <div class="mx-auto max-w-3xl space-y-6">
            <div class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white px-5 py-3.5 text-xs font-medium shadow-xs">
                <div class="flex items-center gap-1.5 text-emerald-600">
                    <CheckCircle2 class="h-4 w-4" />
                    <span>1. Validasi</span>
                </div>
                <div class="flex items-center gap-1.5 text-emerald-600">
                    <CheckCircle2 class="h-4 w-4" />
                    <span>2. Profil</span>
                </div>
                <div class="flex items-center gap-1.5 text-emerald-600">
                    <CheckCircle2 class="h-4 w-4" />
                    <span>3. Persetujuan</span>
                </div>
                <div class="flex items-center gap-1.5 font-semibold text-indigo-600">
                    <span class="flex h-5 w-5 items-center justify-center rounded-full bg-indigo-600 text-[11px] text-white">4</span>
                    <span>Psikotes</span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8 space-y-6">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-xs font-semibold text-indigo-600">{{ sessionTitle }}</p>
                        <h1 class="mt-1 text-xl font-bold text-slate-900">Ruang Pengerjaan Psikotes</h1>
                        <p class="mt-1 text-sm text-slate-500">
                            Halo {{ participantName }}, kerjakan setiap subtes secara berurutan. Timer akan berjalan setelah Anda menekan <strong>Mulai Subtes</strong>.
                        </p>
                    </div>
                    <div class="shrink-0 rounded-xl bg-indigo-50 px-4 py-2 text-center">
                        <div class="text-xs font-medium text-indigo-600">Progres</div>
                        <div class="text-lg font-bold text-indigo-900 tabular-nums">{{ finishedCount }} / {{ modules.length }}</div>
                    </div>
                </div>

                <div class="space-y-3">
                    <div
                        v-for="mod in modules"
                        :key="mod.id"
                        class="flex flex-col gap-3 rounded-xl border p-4 transition sm:flex-row sm:items-center sm:justify-between"
                        :class="mod.status === 'completed' || mod.status === 'timed_out'
                            ? 'border-emerald-200 bg-emerald-50/40'
                            : mod.id === nextActionableId
                                ? 'border-indigo-300 bg-indigo-50/30 ring-1 ring-indigo-200'
                                : 'border-slate-200 bg-slate-50/60 opacity-75'"
                    >
                        <div class="flex items-center gap-3">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-xs font-bold"
                                :class="mod.status === 'completed' || mod.status === 'timed_out'
                                    ? 'bg-emerald-600 text-white'
                                    : mod.id === nextActionableId
                                        ? 'bg-indigo-600 text-white'
                                        : 'bg-slate-300 text-slate-600'"
                            >
                                <CheckCircle2 v-if="mod.status === 'completed' || mod.status === 'timed_out'" class="h-4.5 w-4.5" />
                                <template v-else>{{ mod.sort_order }}</template>
                            </span>
                            <div>
                                <div class="text-sm font-semibold text-slate-900">{{ mod.name }}</div>
                                <div class="mt-0.5 flex items-center gap-2 text-xs text-slate-500">
                                    <span class="inline-flex items-center gap-1">
                                        <Clock class="h-3.5 w-3.5" />
                                        {{ mod.duration_minutes }} menit
                                    </span>
                                    <span>•</span>
                                    <span>{{ mod.status_label }}</span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <span
                                v-if="mod.status === 'completed' || mod.status === 'timed_out'"
                                class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700"
                            >
                                <CheckCircle2 class="h-3.5 w-3.5" />
                                {{ mod.status_label }}
                            </span>

                            <Link
                                v-else-if="mod.status === 'in_progress'"
                                :href="`/sesi/modul/${mod.id}`"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-amber-500 px-4 py-2 text-xs font-semibold text-white hover:bg-amber-600"
                            >
                                <RotateCw class="h-3.5 w-3.5" />
                                <span>Lanjutkan Subtes</span>
                            </Link>

                            <button
                                v-else-if="mod.id === nextActionableId"
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700"
                                @click="startModule(mod.id)"
                            >
                                <Play class="h-3.5 w-3.5" />
                                <span>Mulai Subtes</span>
                            </button>

                            <span
                                v-else
                                class="inline-flex items-center gap-1 rounded-full bg-slate-200 px-3 py-1 text-xs font-medium text-slate-500"
                            >
                                <Lock class="h-3 w-3" />
                                Menunggu giliran
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
