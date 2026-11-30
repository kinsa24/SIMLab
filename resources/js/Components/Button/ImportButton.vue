<script setup lang="ts">
import { LoaderCircle, Upload } from "lucide-vue-next";

withDefaults(
    defineProps<{
        disabled?: boolean;
        loading?: boolean;
    }>(),
    {
        disabled: false,
        loading: false,
    },
);
</script>

<template>
    <button
        type="button"
        :disabled="disabled || loading"
        :aria-busy="loading || undefined"
        class="inline-flex items-center justify-center gap-2 rounded-md border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 transition duration-150 ease-in-out hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-gray-300 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800"
    >
        <LoaderCircle v-if="loading" class="size-4 animate-spin" />
        <Upload v-else class="size-4" />

        <slot>Import</slot>
    </button>
</template>