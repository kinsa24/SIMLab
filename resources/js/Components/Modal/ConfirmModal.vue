<script setup lang="ts">
import { useBodyScrollLock } from "@/composables/useBodyScrollLock";

const props = defineProps<{
    show: boolean;
    title: string;
    message: string;
}>();

useBodyScrollLock(() => props.show);

const emit = defineEmits<{
    confirm: [];
    cancel: [];
}>();
</script>

<template>
    <Teleport to="body">
        <Transition name="fade">
            <div
                v-if="show"
                class="fixed inset-0 z-50 flex items-center justify-center overscroll-contain bg-black/40 backdrop-blur-sm px-4"
                @click.self="emit('cancel')"
            >
                <Transition name="scale" appear>
                    <div
                        v-if="show"
                        class="max-h-[90vh] w-full max-w-sm overflow-y-auto overscroll-contain rounded-xl bg-white dark:bg-gray-800 p-6 shadow-xl"
                    >
                        <h2 class="text-base sm:text-lg font-semibold text-gray-900 dark:text-gray-100">
                            {{ title }}
                        </h2>
                        <p class="mt-2 text-xs sm:text-sm text-gray-500 dark:text-gray-400">
                            {{ message }}
                        </p>
                        <div class="mt-6 flex justify-end gap-3">
                            <button
                                type="button"
                                @click="emit('cancel')"
                                class="rounded-lg px-4 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700"
                            >
                                Batal
                            </button>
                            <button
                                type="button"
                                @click="emit('confirm')"
                                class="flex items-center gap-2 rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700"
                            >
                                <svg
                                    class="h-4 w-4"
                                    xmlns="http://www.w3.org/2000/svg"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke-width="1.5"
                                    stroke="currentColor"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"
                                    />
                                </svg>
                                Logout
                            </button>
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.15s ease;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}

.scale-enter-active,
.scale-leave-active {
    transition:
        transform 0.15s ease,
        opacity 0.15s ease;
}
.scale-enter-from,
.scale-leave-to {
    transform: scale(0.95);
    opacity: 0;
}
</style>
