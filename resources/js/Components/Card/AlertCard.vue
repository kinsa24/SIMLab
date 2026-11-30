<script setup lang="ts">
const ROUNDED: Record<string, string> = { xl: "rounded-xl", "2xl": "rounded-2xl" };

const VARIANT: Record<string, string> = {
    red: "border border-red-200 bg-red-50 text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-400",
    "red-plain":
        "bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-400",
    emerald:
        "border border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-[#10B981]/10 dark:text-emerald-400",
    "emerald-plain":
        "bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400",
    amber: "border border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-400",
    "amber-plain":
        "bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400",
    slate: "border border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300",
};

withDefaults(
    defineProps<{
        variant?: "red" | "red-plain" | "emerald" | "emerald-plain" | "amber" | "amber-plain" | "slate";
        rounded?: "xl" | "2xl";
        padding?: "p-3" | "p-4" | "px-4 py-3";
    }>(),
    { variant: "red", rounded: "xl", padding: "p-4" },
);
</script>

<template>
    <div :class="[ROUNDED[rounded], padding, VARIANT[variant]]">
        <slot />
    </div>
</template>
