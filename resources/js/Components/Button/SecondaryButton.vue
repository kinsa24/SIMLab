<script setup lang="ts">
withDefaults(
    defineProps<{
        type?: "button" | "submit" | "reset";
        disabled?: boolean;
    }>(),
    {
        type: "button",
        disabled: false,
    },
);
</script>

<template>
    <button
        :type="type"
        :disabled="disabled"
        class="inline-flex items-center justify-center gap-2 rounded-md bg-gray-200 px-4 py-2 text-xs font-semibold text-gray-700 transition duration-150 ease-in-out hover:bg-gray-300 focus:outline-none focus:ring-2 focus:ring-gray-400 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-25 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700"
    >
        <slot />
    </button>
</template>
