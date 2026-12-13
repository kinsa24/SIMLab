<script setup lang="ts">
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import SkeletonTableCard from "@/Components/Skeleton/SkeletonTableCard.vue";

/** Skeleton halaman Peminjaman (`Admin/Peminjaman/Main/index.vue`). */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" with-actions />

        <SkeletonTableCard
            :rows="10"
            :columns="[
                { width: '6%', align: 'left', bar: 'h-3 w-5' },
                { width: '22%', align: 'left' },
                { width: '12%', align: 'left', bar: 'h-3 w-12' },
                { width: '12%' },
                { width: '11%' },
                { width: '13%' },
                { width: '16%', align: 'center', bar: 'mx-auto h-5 w-16 rounded-lg' },
                { width: '8%', align: 'right', bar: 'ml-auto h-7 w-9 rounded-md' },
            ]"
            :filters="['w-full min-w-0 flex-1 rounded-lg sm:max-w-sm', 'w-40 shrink-0 rounded-lg']"
            filters-class="flex w-full flex-nowrap items-center gap-3"
        />
    </div>
</template>
