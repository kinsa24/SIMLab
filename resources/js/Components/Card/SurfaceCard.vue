<script setup lang="ts">
const ROUNDED: Record<string, string> = { lg: "rounded-lg", xl: "rounded-xl", "2xl": "rounded-2xl", "3xl": "rounded-3xl" };

withDefaults(
    defineProps<{
        rounded?: "lg" | "xl" | "2xl" | "3xl";
        padding?: "none" | "p-4" | "p-5" | "p-6" | "p-8" | "p-6 sm:p-8";
    }>(),
    { rounded: "lg", padding: "p-6" },
);
</script>

<template>
    <div
        :class="[
            ROUNDED[rounded],
            padding === 'none' ? '' : padding,
            'border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900',
        ]"
    >
        <slot />
    </div>
</template>
