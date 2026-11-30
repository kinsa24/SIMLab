<script setup lang="ts">
import { Save } from "lucide-vue-next";

withDefaults(
    defineProps<{
        type?: "button" | "submit" | "reset";
        disabled?: boolean;
        showIcon?: boolean;
    }>(),
    {
        type: "submit",
        disabled: false,
        showIcon: false,
    },
);
</script>

<template>
    <button
        :type="type"
        :disabled="disabled"
        class="inline-flex items-center justify-center gap-2 rounded-md bg-secondary px-4 py-2 text-xs font-semibold text-secondary-foreground transition duration-150 ease-in-out hover:bg-secondary/80 focus:outline-none focus:ring-2 focus:ring-gray-400/50 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
    >
        <Save v-if="showIcon" class="size-4" aria-hidden="true" />
        <slot />
    </button>
</template>