<script setup lang="ts">
import Dropdown from "@/Components/Dropdown/Dropdown.vue";
import { MoreVertical } from "lucide-vue-next";

withDefaults(
    defineProps<{
        align?: "left" | "right";
        width?: string;
    }>(),
    {
        align: "right",
        width: "48",
    },
);
</script>

<template>
    <Dropdown align="right" width="48" close-on-click fixed>
        <template #trigger>
            <button
                type="button"
                title="Aksi"
                class="inline-flex items-center justify-center rounded-lg border border-gray-200 p-2 text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
            >
                <MoreVertical class="h-4 w-4" />
            </button>
        </template>

        <template #content>
            <slot />
        </template>
    </Dropdown>
</template>
