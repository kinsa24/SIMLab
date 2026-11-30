<script setup lang="ts">
defineProps<{
    shownCount: number;
    totalData: number;
}>();
</script>

<template>
    <p class="text-xs text-gray-500 dark:text-gray-400">
        Menampilkan {{ shownCount }} dari {{ totalData }} barang
    </p>
</template>
