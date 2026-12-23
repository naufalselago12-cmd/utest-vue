<script setup lang="ts">
import { computed, onBeforeUnmount, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ArrowRight, Camera, CheckCircle2, Clock, Loader2, ShieldCheck } from 'lucide-vue-next';

interface ModuleSummary {
    id: number;
    sort_order: number;
    name: string | null;
    duration_minutes: number;
}

const props = defineProps<{
    session: {
        title: string;
        description: string | null;
        require_camera: boolean;
        anti_tab_switch: boolean;
        instructions: string;
        consent_text: string;
        modules: ModuleSummary[];
    };
    participantName: string;
    hasVerificationPhoto: boolean;
}>();

const form = useForm({
    agreed: false,
});

const photoReady = ref(props.hasVerificationPhoto);
const cameraActive = ref(false);
const cameraError = ref<string | null>(null);
const uploadingPhoto = ref(false);
const videoRef = ref<HTMLVideoElement | null>(null);
const previewDataUrl = ref<string | null>(null);
let mediaStream: MediaStream | null = null;

const totalDuration = computed(() =>
    props.session.modules.reduce((acc, m) => acc + m.duration_minutes, 0),
);

const startCamera = async () => {
    cameraError.value = null;
    try {
        mediaStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
        cameraActive.value = true;
        setTimeout(() => {
            if (videoRef.value && mediaStream) {
                videoRef.value.srcObject = mediaStream;
                videoRef.value.play();
            }
        }, 50);
    } catch {
        cameraError.value = 'Tidak dapat mengakses kamera. Pastikan izin kamera diaktifkan di browser Anda.';
    }
};

const stopCamera = () => {
    if (mediaStream) {
        mediaStream.getTracks().forEach((track) => track.stop());
        mediaStream = null;
    }
    cameraActive.value = false;
};

const capturePhoto = async () => {
    if (!videoRef.value) return;
    const canvas = document.createElement('canvas');
    canvas.width = videoRef.value.videoWidth || 640;
    canvas.height = videoRef.value.videoHeight || 480;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    ctx.drawImage(videoRef.value, 0, 0, canvas.width, canvas.height);
    previewDataUrl.value = canvas.toDataURL('image/jpeg', 0.85);

    uploadingPhoto.value = true;
    cameraError.value = null;

    canvas.toBlob(async (blob) => {
        if (!blob) {
            uploadingPhoto.value = false;
            return;
        }
        try {
            const fd = new FormData();
            fd.append('photo', blob, 'verification.jpg');
            const csrf = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null)?.content ?? '';
            const res = await fetch('/sesi/foto-verifikasi', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                body: fd,
            });
            if (!res.ok) {
                throw new Error('Upload gagal');
            }
            photoReady.value = true;
            stopCamera();
        } catch {
            cameraError.value = 'Gagal mengunggah foto verifikasi. Silakan coba lagi.';
        } finally {
            uploadingPhoto.value = false;
        }
    }, 'image/jpeg', 0.85);
};

onBeforeUnmount(stopCamera);

const submit = () => {
    form.post('/sesi/persetujuan');
};
</script>

<template>
    <Head title="Persetujuan & Instruksi Psikotes" />

    <div class="min-h-screen bg-slate-50 px-4 py-8 sm:px-6">
        <div class="mx-auto max-w-3xl space-y-6">
            <!-- Stepper -->
            <div class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white px-5 py-3.5 text-xs font-medium shadow-xs">
                <div class="flex items-center gap-1.5 text-emerald-600">
                    <CheckCircle2 class="h-4 w-4" />
                    <span>1. Validasi</span>
                </div>
                <div class="flex items-center gap-1.5 text-emerald-600">
                    <CheckCircle2 class="h-4 w-4" />
                    <span>2. Profil</span>
                </div>
                <div class="flex items-center gap-1.5 font-semibold text-indigo-600">
                    <span class="flex h-5 w-5 items-center justify-center rounded-full bg-indigo-600 text-[11px] text-white">3</span>
                    <span>Persetujuan</span>
                </div>
                <div class="flex items-center gap-1.5 text-slate-400">
                    <span class="flex h-5 w-5 items-center justify-center rounded-full bg-slate-200 text-[11px] text-slate-600">4</span>
                    <span>Psikotes</span>
                </div>
            </div>

            <!-- Main Card -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8 space-y-6">
                <div class="flex items-start gap-3 border-b border-slate-100 pb-5">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                        <ShieldCheck class="h-5 w-5" />
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-indigo-600">{{ session.title }}</p>
                        <h1 class="text-xl font-bold text-slate-900">Persetujuan &amp; Instruksi Pengerjaan</h1>
                        <p class="mt-0.5 text-xs text-slate-500">Halo {{ participantName }}, baca rangkaian tes dan instruksi berikut sebelum memulai.</p>
                    </div>
                </div>

                <!-- Rangkaian Tes -->
                <div>
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-slate-800">Rangkaian Paket Tes</h2>
                        <span class="text-xs font-medium text-slate-500">Total {{ totalDuration }} menit</span>
                    </div>
                    <div class="mt-2.5 grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <div
                            v-for="mod in session.modules"
                            :key="mod.id"
                            class="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs"
                        >
                            <div class="flex items-center gap-2 font-medium text-slate-800">
                                <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-indigo-600 text-[11px] font-bold text-white">
                                    {{ mod.sort_order }}
                                </span>
                                <span>{{ mod.name }}</span>
                            </div>
                            <span class="inline-flex items-center gap-1 text-slate-500">
                                <Clock class="h-3.5 w-3.5" />
                                {{ mod.duration_minutes }} mnt
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Instruksi -->
                <div>
                    <h2 class="text-sm font-semibold text-slate-800">Instruksi &amp; Tata Tertib</h2>
                    <div class="mt-2 whitespace-pre-line rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm leading-relaxed text-slate-700">
                        {{ session.instructions }}
                    </div>
                </div>

                <!-- Verifikasi Kamera (jika wajib) -->
                <div v-if="session.require_camera" class="rounded-xl border border-amber-200 bg-amber-50/50 p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <Camera class="h-4 w-4 text-amber-700" />
                            <h3 class="text-sm font-semibold text-amber-900">Verifikasi Foto Kamera (Wajib)</h3>
                        </div>
                        <span
                            v-if="photoReady"
                            class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700"
                        >
                            <CheckCircle2 class="h-3.5 w-3.5" />
                            Terverifikasi
                        </span>
                    </div>

                    <p v-if="cameraError" class="text-xs text-red-600">{{ cameraError }}</p>
                    <p v-if="(form.errors as Record<string, string>).photo" class="text-xs text-red-600">
                        {{ (form.errors as Record<string, string>).photo }}
                    </p>

                    <div v-if="cameraActive" class="space-y-3">
                        <video ref="videoRef" autoplay playsinline class="mx-auto max-h-60 rounded-xl border border-slate-300 bg-black" />
                        <div class="flex justify-center gap-2">
                            <button
                                type="button"
                                :disabled="uploadingPhoto"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700 disabled:opacity-60"
                                @click="capturePhoto"
                            >
                                <Loader2 v-if="uploadingPhoto" class="h-3.5 w-3.5 animate-spin" />
                                <Camera v-else class="h-3.5 w-3.5" />
                                <span>Ambil Foto Verifikasi</span>
                            </button>
                            <button
                                type="button"
                                class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-600"
                                @click="stopCamera"
                            >
                                Batal
                            </button>
                        </div>
                    </div>

                    <div v-else class="flex flex-wrap items-center gap-3">
                        <img
                            v-if="previewDataUrl"
                            :src="previewDataUrl"
                            alt="Foto verifikasi"
                            class="h-16 w-20 rounded-lg border border-slate-300 object-cover"
                        />
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-amber-300 bg-white px-4 py-2 text-xs font-semibold text-amber-800 hover:bg-amber-50"
                            @click="startCamera"
                        >
                            <Camera class="h-3.5 w-3.5" />
                            <span>{{ photoReady ? 'Ambil Ulang Foto' : 'Buka Kamera & Ambil Foto' }}</span>
                        </button>
                    </div>
                </div>

                <!-- Consent Form -->
                <form class="space-y-4 border-t border-slate-100 pt-5" @submit.prevent="submit">
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 hover:bg-slate-50">
                        <input
                            v-model="form.agreed"
                            type="checkbox"
                            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                        />
                        <span class="text-sm text-slate-700">{{ session.consent_text }}</span>
                    </label>
                    <p v-if="form.errors.agreed" class="text-xs text-red-600">{{ form.errors.agreed }}</p>

                    <div class="flex justify-end">
                        <button
                            type="submit"
                            :disabled="form.processing || !form.agreed || (session.require_camera && !photoReady)"
                            class="inline-flex h-11 items-center gap-2 rounded-xl bg-indigo-600 px-6 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:opacity-50"
                        >
                            <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
                            <template v-else>
                                <span>Setuju &amp; Masuk ke Ruang Tes</span>
                                <ArrowRight class="h-4 w-4" />
                            </template>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
