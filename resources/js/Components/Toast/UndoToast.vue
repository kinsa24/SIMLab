<script setup lang="ts">
import { onBeforeUnmount, watch } from "vue";

const props = withDefaults(
    defineProps<{
        open: boolean;
        message?: string;
        actionLabel?: string;
        duration?: number;
        /** Kunci untuk me-restart hitungan & animasi saat toast dipakai ulang. */
        token?: number;
    }>(),
    {
        message: "Barang dihapus",
        actionLabel: "Urungkan",
        duration: 3000,
        token: 0,
    },
);

const emit = defineEmits<{
    (e: "undo"): void;
    (e: "dismiss"): void;
}>();

let timer: ReturnType<typeof setTimeout> | undefined;

function bersihkanTimer() {
    if (timer !== undefined) {
        clearTimeout(timer);
        timer = undefined;
    }
}

// Buka/restart: jalankan ulang timer supaya durasi dihitung dari awal.
watch(
    () => [props.open, props.token] as const,
    ([open]) => {
        bersihkanTimer();

        if (open) {
            timer = setTimeout(() => emit("dismiss"), props.duration);
        }
    },
    { immediate: true },
);

onBeforeUnmount(bersihkanTimer);
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="translate-y-2 opacity-0"
            leave-active-class="transition duration-150 ease-in"
            leave-to-class="translate-y-2 opacity-0"
        >
            <!-- Dinaikkan di mobile supaya tidak menutupi bar total/aksi yang sticky -->
            <div
                v-if="open"
                class="pointer-events-none fixed inset-x-0 bottom-24 z-[60] flex justify-center px-4 lg:bottom-6"
            >
                <div
                    role="status"
                    aria-live="polite"
                    class="pointer-events-auto relative flex w-full max-w-md items-center justify-between gap-3 overflow-hidden rounded-xl bg-gray-900 px-4 py-3 text-white shadow-lg dark:bg-gray-800"
                >
                    <span class="text-xs font-medium">{{ message }}</span>

                    <button
                        type="button"
                        class="shrink-0 rounded-md border border-white/30 px-2.5 py-1 text-xs font-semibold text-white transition-colors hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/60"
                        @click="emit('undo')"
                    >
                        {{ actionLabel }}
                    </button>

                    <!-- Garis progres menyusut dari kanan ke kiri -->
                    <span
                        :key="token"
                        aria-hidden="true"
                        class="undo-toast-progress absolute bottom-0 left-0 h-0.5 w-full bg-white/50"
                        :style="{ animationDuration: `${duration}ms` }"
                    />
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.undo-toast-progress {
    transform-origin: left;
    animation-name: undo-toast-shrink;
    animation-timing-function: linear;
    animation-fill-mode: forwards;
}

@keyframes undo-toast-shrink {
    from {
        transform: scaleX(1);
    }
    to {
        transform: scaleX(0);
    }
}
</style>
