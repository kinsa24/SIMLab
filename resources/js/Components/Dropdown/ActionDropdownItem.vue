<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import type { FunctionalComponent } from "vue";

withDefaults(
    defineProps<{
        icon: FunctionalComponent;
        label: string;
        href?: string;
        /** Buka tautan di tab baru (mis. PDF / print). */
        external?: boolean;
        variant?: "default" | "primary" | "danger";
        disabled?: boolean;
    }>(),
    {
        href: undefined,
        external: false,
        variant: "default",
        disabled: false,
    },
);

const emit = defineEmits<{
    (e: "click"): void;
}>();

const variantClasses = {
    default: "text-gray-700 dark:text-gray-200",
    primary: "text-emerald-700 dark:text-emerald-400",
    danger: "text-red-600 dark:text-red-400",
};

const iconClasses = {
    default: "text-gray-400",
    primary: "text-emerald-500",
    danger: "text-red-600 dark:text-red-400",
};
</script>

<template>
    <a
        v-if="href && external"
        :href="href"
        target="_blank"
        rel="noopener"
        :class="[
            'flex w-full items-center gap-2.5 px-4 py-2 text-xs font-normal text-left hover:bg-gray-100 dark:hover:bg-gray-800',
            variantClasses[variant],
        ]"
    >
        <component
            :is="icon"
            class="h-4 w-4 shrink-0"
            :class="iconClasses[variant]"
        />
        {{ label }}
    </a>

    <Link
        v-else-if="href"
        :href="href"
        :class="[
            'flex w-full items-center gap-2.5 px-4 py-2 text-xs font-normal text-left hover:bg-gray-100 dark:hover:bg-gray-800',
            variantClasses[variant],
        ]"
    >
        <component
            :is="icon"
            class="h-4 w-4 shrink-0"
            :class="iconClasses[variant]"
        />
        {{ label }}
    </Link>

    <button
        v-else
        type="button"
        :disabled="disabled"
        @click="emit('click')"
        :class="[
            'flex w-full items-center gap-2.5 px-4 py-2 text-xs font-normal text-left hover:bg-gray-100 dark:hover:bg-gray-800 disabled:cursor-not-allowed disabled:opacity-40',
            variantClasses[variant],
        ]"
    >
        <component
            :is="icon"
            class="h-4 w-4 shrink-0"
            :class="iconClasses[variant]"
        />
        {{ label }}
    </button>
</template>
