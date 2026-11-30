<script setup lang="ts">
defineProps<{
    visible: boolean;
    thumbWidth: number;
    thumbLeft: number;
}>();
</script>

<template>
    <!-- Indikator scroll horizontal (khusus tampilan kecil): garis tipis, tanpa teks -->
    <div
        v-if="visible"
        class="border-t border-gray-200 px-4 py-2 dark:border-gray-800 md:hidden"
        aria-hidden="true"
    >
        <div class="relative h-[3px] w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
            <div
                class="absolute inset-y-0 rounded-full bg-gray-400 dark:bg-gray-500"
                :style="{ width: thumbWidth + '%', left: thumbLeft + '%' }"
            />
        </div>
    </div>
</template>
