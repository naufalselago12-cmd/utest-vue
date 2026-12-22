<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Clock } from 'lucide-vue-next';

const props = defineProps<{
    initialSeconds: number;
}>();

const emit = defineEmits<{
    (e: 'tick', remaining: number): void;
    (e: 'expired'): void;
}>();

const remaining = ref(Math.max(0, props.initialSeconds));
let timerId: number | null = null;

const formatted = computed(() => {
    const h = Math.floor(remaining.value / 3600);
    const m = Math.floor((remaining.value % 3600) / 60);
    const s = remaining.value % 60;
    return [h, m, s].map((v) => String(v).padStart(2, '0')).join(':');
});

const isCritical = computed(() => remaining.value <= 60);

onMounted(() => {
    if (remaining.value <= 0) {
        emit('expired');
        return;
    }

    timerId = window.setInterval(() => {
        remaining.value -= 1;
        emit('tick', remaining.value);
        if (remaining.value <= 0 && timerId !== null) {
            window.clearInterval(timerId);
            timerId = null;
            emit('expired');
        }
    }, 1000);
});

onBeforeUnmount(() => {
    if (timerId !== null) {
        window.clearInterval(timerId);
    }
});
</script>

<template>
    <div
        :class="[
            'inline-flex items-center gap-2 rounded-xl border px-3.5 py-2 font-mono text-sm font-bold shadow-sm transition',
            isCritical
                ? 'border-red-300 bg-red-50 text-red-700 animate-pulse'
                : 'border-slate-200 bg-white text-slate-800',
        ]"
    >
        <Clock class="h-4 w-4 shrink-0" />
        <span>{{ formatted }}</span>
    </div>
</template>
