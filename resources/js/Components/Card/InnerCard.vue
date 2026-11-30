<script setup lang="ts">
withDefaults(defineProps<{ variant?: "slate" | "gray" }>(), { variant: "slate" });
</script>

<template>
    <div
        :class="[
            'rounded-lg p-4',
            variant === 'gray'
                ? 'border border-gray-200 bg-gray-50 dark:border-gray-800 dark:bg-gray-800/40'
                : 'bg-slate-50 dark:bg-slate-950',
        ]"
    >
        <slot />
    </div>
</template>
