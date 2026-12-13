<script setup lang="ts">
import Skeleton from "./Skeleton.vue";

/**
 * Replika baris tab di bawah hero (pola `TabNav` admin: FAQ, Kelola User,
 * Informasi Publik). Tinggi mengikuti padding `px-4 py-2.5` + garis bawah.
 */
withDefaults(defineProps<{ tabs?: number }>(), { tabs: 3 });
</script>

<template>
    <div
        class="flex gap-1 overflow-x-auto border-b border-gray-200 dark:border-gray-800"
        aria-hidden="true"
    >
        <div v-for="tab in tabs" :key="tab" class="border-b-2 border-transparent px-4 py-2.5">
            <Skeleton class="h-2.5" :class="tab === 1 ? 'w-12' : 'w-20'" />
        </div>
    </div>
</template>
