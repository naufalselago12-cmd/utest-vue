<script setup lang="ts">
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { ArrowRight, Camera, Loader2 } from 'lucide-vue-next';
import PesertaLayout from '@/Layouts/PesertaLayout.vue';
import WebcamProctor from '@/Components/Exam/WebcamProctor.vue';

const props = defineProps<{
    t: string | null;
    h: string | null;
    i: string | null;
    s: string | null;
    wm: string | null;
}>();

const proctorRef = ref<InstanceType<typeof WebcamProctor> | null>(null);
const processing = ref(false);
const errorMsg = ref<string | null>(null);

const nextUrlMap: Record<string, string> = {
    '1': '/tes12',
    '2': '/tes2',
    '3': '/disc',
    '4': '/papi',
};

const takeSnapshotAndContinue = async () => {
    if (!proctorRef.value || processing.value) return;
    processing.value = true;
    errorMsg.value = null;

    const filename = await proctorRef.value.captureAndUpload();
    if (!filename) {
        errorMsg.value = 'Pastikan kamera aktif dan izinkan akses kamera sebelum melanjutkan.';
        processing.value = false;
        return;
    }

    const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
    const tVal = props.t ?? '1';

    await fetch(`/simpanFotoDb?t=${encodeURIComponent(tVal)}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-CSRF-TOKEN': csrf,
        },
        body: new URLSearchParams({ foto: filename }),
    });

    const target = nextUrlMap[tVal] ?? '/tes12';
    const query = new URLSearchParams();
    if (props.h !== null) query.set('h', props.h);
    if (props.i !== null) query.set('i', props.i);
    if (props.s !== null) query.set('s', props.s);
    if (props.wm !== null) query.set('wm', props.wm);

    const qs = query.toString();
    router.visit(qs ? `${target}?${qs}` : target);
};
</script>

<template>
    <Head title="Verifikasi Foto Diri" />

    <PesertaLayout title="Verifikasi Kamera">
        <div class="mx-auto max-w-xl space-y-6 rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-sm sm:p-8">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">
                    <Camera class="h-3.5 w-3.5" />
                    Tahap {{ t ?? '1' }}
                </span>
                <h1 class="mt-3 text-xl font-bold text-slate-900">Ambil Foto Diri</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Posisikan wajah Anda terlihat jelas di kamera sebelum masuk ke halaman tes.
                </p>
            </div>

            <WebcamProctor ref="proctorRef" @error="(msg) => (errorMsg = msg)" />

            <p v-if="errorMsg" class="text-sm font-medium text-red-600">{{ errorMsg }}</p>

            <button
                type="button"
                :disabled="processing"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 disabled:opacity-60"
                @click="takeSnapshotAndContinue"
            >
                <Loader2 v-if="processing" class="h-4 w-4 animate-spin" />
                <Camera v-else class="h-4 w-4" />
                <span>{{ processing ? 'Menyimpan...' : 'Ambil Foto & Lanjut Tes' }}</span>
                <ArrowRight v-if="!processing" class="h-4 w-4" />
            </button>
        </div>
    </PesertaLayout>
</template>
