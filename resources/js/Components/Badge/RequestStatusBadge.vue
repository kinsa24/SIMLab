<script setup lang="ts">
import { computed } from "vue";
import { requestStatusColors, requestStatusLabel } from "@/composables/useRequestBarangMeta";

const props = withDefaults(
    defineProps<{
        status: string;
        /** Override label (mis. teks khusus halaman tertentu). */
        label?: string;
        /** Tampilkan titik berwarna di kiri label. */
        dot?: boolean;
    }>(),
    {
        label: undefined,
        dot: false,
    },
);

const FALLBACK = "bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400";

const color = computed(() => requestStatusColors[props.status] ?? FALLBACK);
const text = computed(() => props.label ?? requestStatusLabel(props.status));
</script>

<template>
    <span class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs" :class="color">
        <span v-if="dot" class="size-1.5 shrink-0 rounded-full bg-current" aria-hidden="true"></span>
        {{ text }}
    </span>
</template>
