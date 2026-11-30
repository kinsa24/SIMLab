<script setup lang="ts">
import { computed, onUnmounted, ref, watch } from "vue";

const props = defineProps<{
    message: string;
}>();

const emit = defineEmits<{
    (e: "expire"): void;
}>();

const remaining = ref(0);
let timer: ReturnType<typeof setInterval> | null = null;

const total = computed(() => {
    const match = props.message.match(/(\d+)\s*detik/);

    return match ? Number.parseInt(match[1], 10) : 0;
});

const label = computed(() => {
    const seconds = remaining.value;

    if (seconds > 60) {
        const menit = Math.floor(seconds / 60);
        const detik = seconds % 60;

        return detik > 0 ? `${menit} menit ${detik} detik` : `${menit} menit`;
    }

    return `${seconds} detik`;
});

const stop = () => {
    if (timer !== null) {
        clearInterval(timer);
        timer = null;
    }
};

const start = (seconds: number) => {
    stop();
    remaining.value = seconds;

    if (seconds <= 0) {
        emit("expire");

        return;
    }

    timer = setInterval(() => {
        remaining.value -= 1;

        if (remaining.value <= 0) {
            stop();
            emit("expire");
        }
    }, 1000);
};

watch(
    () => props.message,
    (message) => {
        if (!message) {
            stop();
            remaining.value = 0;

            return;
        }

        start(total.value);
    },
    { immediate: true },
);

onUnmounted(stop);
</script>

<template>
    <div v-if="remaining > 0" class="flex items-start gap-2 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        <svg
            xmlns="http://www.w3.org/2000/svg"
            class="mt-0.5 h-4 w-4 shrink-0"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
            stroke-width="1.8"
        >
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <p>Terlalu banyak percobaan. Coba lagi dalam {{ label }}.</p>
    </div>
</template>
