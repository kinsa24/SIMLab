<script setup lang="ts">
import type { Component } from "vue";

defineProps<{
    value?: string;
    for?: string;
    required?: boolean;
    /** Ikon opsional di kiri teks label (mis. CalendarDays). */
    icon?: Component;
}>();
</script>

<template>
    <label
        :for="$props.for"
        class="block text-sm font-medium text-gray-700 dark:text-gray-300"
    >
        <span v-if="icon" class="mr-1.5 inline-flex align-middle">
            <component :is="icon" class="size-3.5 shrink-0" aria-hidden="true" />
        </span>
        <template v-if="value">
            {{ value }}<span
                v-if="required"
                class="ml-0.5 align-super text-xs text-red-500"
                aria-hidden="true"
            >*</span>
        </template>
        <template v-else>
            <slot /><span
                v-if="required"
                class="ml-0.5 align-super text-xs text-red-500"
                aria-hidden="true"
            >*</span>
        </template>
    </label>
</template>
