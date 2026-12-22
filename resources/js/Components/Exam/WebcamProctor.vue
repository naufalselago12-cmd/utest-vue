<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { Camera, RefreshCw } from 'lucide-vue-next';

const props = defineProps<{
    compact?: boolean;
}>();

const emit = defineEmits<{
    (e: 'captured', filename: string): void;
    (e: 'error', message: string): void;
}>();

const videoRef = ref<HTMLVideoElement | null>(null);
const streamRef = ref<MediaStream | null>(null);
const cameraReady = ref(false);
const cameraError = ref<string | null>(null);
const uploading = ref(false);
const previewUrl = ref<string | null>(null);

const startCamera = async () => {
    cameraError.value = null;
    try {
        const stream = await navigator.mediaDevices.getUserMedia({
            video: { width: { ideal: 640 }, height: { ideal: 480 }, facingMode: 'user' },
            audio: false,
        });
        streamRef.value = stream;
        if (videoRef.value) {
            videoRef.value.srcObject = stream;
            await videoRef.value.play();
        }
        cameraReady.value = true;
    } catch {
        const msg = 'Kamera tidak dapat diakses. Pastikan izin kamera di browser sudah aktif.';
        cameraError.value = msg;
        emit('error', msg);
    }
};

const captureAndUpload = async (): Promise<string | null> => {
    if (!videoRef.value || !cameraReady.value) {
        return null;
    }

    uploading.value = true;
    try {
        const canvas = document.createElement('canvas');
        canvas.width = videoRef.value.videoWidth || 640;
        canvas.height = videoRef.value.videoHeight || 480;
        const ctx = canvas.getContext('2d');
        if (!ctx) return null;

        ctx.drawImage(videoRef.value, 0, 0, canvas.width, canvas.height);
        previewUrl.value = canvas.toDataURL('image/jpeg', 0.85);

        const blob = await new Promise<Blob | null>((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.85));
        if (!blob) return null;

        const formData = new FormData();
        formData.append('webcam', blob, 'capture.jpg');

        const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
        const res = await fetch('/simpan-foto', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf },
            body: formData,
        });

        if (!res.ok) {
            throw new Error('Gagal mengunggah foto.');
        }

        const filename = (await res.text()).trim();
        emit('captured', filename);
        return filename;
    } catch {
        emit('error', 'Gagal mengunggah foto webcam.');
        return null;
    } finally {
        uploading.value = false;
    }
};

defineExpose({ captureAndUpload, cameraReady });

onMounted(() => {
    startCamera();
});

onBeforeUnmount(() => {
    streamRef.value?.getTracks().forEach((track) => track.stop());
});
</script>

<template>
    <div class="space-y-3">
        <div
            :class="[
                'relative overflow-hidden rounded-2xl border border-slate-200 bg-slate-900',
                compact ? 'aspect-video w-44' : 'aspect-video w-full max-w-md mx-auto',
            ]"
        >
            <video ref="videoRef" autoplay playsinline muted class="h-full w-full object-cover" />

            <div
                v-if="cameraError"
                class="absolute inset-0 flex flex-col items-center justify-center bg-slate-900/90 p-4 text-center text-xs text-red-300"
            >
                <Camera class="mb-2 h-6 w-6 text-red-400" />
                <p>{{ cameraError }}</p>
                <button
                    type="button"
                    class="mt-3 inline-flex items-center gap-1 rounded-lg bg-white/10 px-3 py-1.5 text-white hover:bg-white/20"
                    @click="startCamera"
                >
                    <RefreshCw class="h-3.5 w-3.5" />
                    <span>Coba Lagi</span>
                </button>
            </div>
        </div>

        <img
            v-if="previewUrl && !compact"
            :src="previewUrl"
            alt="Preview Foto"
            class="mx-auto h-32 rounded-xl border border-slate-200 object-cover"
        />
    </div>
</template>
