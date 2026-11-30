<script setup lang="ts">
import { Search } from "lucide-vue-next";

defineProps<{
    message: string;
}>();
</script>

<template>
    <div class="flex flex-col items-center justify-center gap-3 text-center">
        <span
            class="flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 text-gray-400 dark:bg-gray-800 dark:text-gray-500"
        >
            <Search class="h-5 w-5" aria-hidden="true" />
        </span>
        <p class="text-xs text-gray-400 sm:text-sm dark:text-gray-500">{{ message }}</p>
    </div>
</template>
