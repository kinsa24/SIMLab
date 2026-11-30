<script setup lang="ts">
import { computed } from "vue";
import { useBodyScrollLock } from "@/composables/useBodyScrollLock";

const props = defineProps<{
    open: boolean;
    /**
     * Perilaku lebar panel.
     * `full` (default): memenuhi lebar maksimum.
     * `fit`: mengikuti konten di desktop, penuh di mobile.
     */
    width?: "full" | "fit";
    /** Lebar maksimum panel (kelas Tailwind) */
    maxWidth?: string;
    /**
     * Kelas panel (pengganti gaya default).
     * Default: rounded-xl, border, bg putih, shadow.
     * `overflow-hidden` selalu diterapkan agar sudut tetap bulat.
     */
    panelClass?: string;
    /** Kelas padding konten (default `p-6`). */
    bodyClass?: string;
    /**
     * Kelas overlay (pengganti default).
     * Scroll layar ditangani overlay, sehingga popup sendiri
     * tidak pernah menampilkan scrollbar (sudut tetap bulat).
     */
    overlayClass?: string;
}>();

const emit = defineEmits<{
    (e: "close"): void;
}>();

const DEFAULT_OVERLAY = "fixed inset-0 z-50 overflow-y-auto bg-black/40 px-4 py-8";

useBodyScrollLock(() => props.open);

const overlayClasses = computed(
    () => `${props.overlayClass ?? DEFAULT_OVERLAY} overscroll-contain`,
);

const panelClasses = computed(
    () => props.panelClass ?? "rounded-xl border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-800",
);

const panelWidthClasses = computed(() => (props.width === "fit" ? "w-full sm:w-fit" : "w-full"));
</script>

<template>
    <Teleport to="body">
        <div v-if="open" :class="overlayClasses" @click.self="emit('close')">
            <div class="flex min-h-full items-center justify-center" @click.self="emit('close')">
                <div :class="[panelWidthClasses, 'overflow-hidden', maxWidth ?? 'max-w-sm', panelClasses]">
                    <div :class="bodyClass ?? 'p-6'">
                        <slot />
                    </div>
                </div>
            </div>
        </div>
    </Teleport>
</template>
