<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { AlertTriangle } from 'lucide-vue-next';

const props = defineProps<{
    initialCount?: number;
}>();

const emit = defineEmits<{
    (e: 'change', count: number): void;
}>();

const switchCount = ref(props.initialCount ?? 0);

const handleVisibility = () => {
    if (document.hidden) {
        switchCount.value += 1;
        emit('change', switchCount.value);
    }
};

onMounted(() => {
    document.addEventListener('visibilitychange', handleVisibility);
});

onBeforeUnmount(() => {
    document.removeEventListener('visibilitychange', handleVisibility);
});
</script>

<template>
    <div
        v-if="switchCount > 0"
        class="inline-flex items-center gap-1.5 rounded-xl border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-800"
    >
        <AlertTriangle class="h-3.5 w-3.5 shrink-0" />
        <span>Pindah tab terdeteksi: {{ switchCount }}x</span>
    </div>
</template>
