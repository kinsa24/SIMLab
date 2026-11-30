<script setup lang="ts">
import { TABS, type TabKey } from "./tabs";

defineProps<{
    /** Tab yang sedang dibuka pada halaman Kelola Landing Page. */
    active: TabKey;
}>();

const emit = defineEmits<{
    (e: "pilih", tab: TabKey): void;
}>();

const inactiveClass =
    "border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300";
const activeClass = "border-[#059669] text-[#059669]";
</script>

<template>
    <!-- Navigasi tab lokal (tanpa request): klik hanya mengganti tampilan tab -->
    <div class="flex gap-1 overflow-x-auto border-b border-gray-200 dark:border-gray-800">
        <button
            v-for="tab in TABS"
            :key="tab.key"
            type="button"
            :class="[
                'shrink-0 whitespace-nowrap border-b-2 px-4 py-2.5 text-xs font-medium transition',
                active === tab.key ? activeClass : inactiveClass,
            ]"
            @click="emit('pilih', tab.key)"
        >
            {{ tab.label }}
        </button>
    </div>
</template>
