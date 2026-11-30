<script setup lang="ts">
const THEME: Record<string, string> = {
    gray: "dark:border-gray-800 dark:bg-gray-900",
    slate: "dark:border-slate-700 dark:bg-slate-900",
};

withDefaults(
    defineProps<{
        as?: "div" | "a";
        padding?: "p-4" | "px-8 py-6" | "p-0";
        theme?: "gray" | "slate";
        layout?: "vertical" | "horizontal";
    }>(),
    { as: "div", padding: "p-4", theme: "gray", layout: "vertical" },
);
</script>

<template>
    <component
        :is="as"
        :class="[
            'rounded-lg border border-gray-200 bg-white shadow-sm transition',
            padding,
            THEME[theme],
            layout === 'horizontal'
                ? 'flex flex-row items-center gap-3'
                : 'flex flex-col',
        ]"
    >
        <slot />
    </component>
</template>
