<script setup lang="ts">
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import SkeletonTableCard from "@/Components/Skeleton/SkeletonTableCard.vue";
import SkeletonTabs from "@/Components/Skeleton/SkeletonTabs.vue";

/** Skeleton halaman Settings › Kelola FAQ (`Admin/FAQ/Main/index.vue`) tab FAQ. */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" with-actions />

        <SkeletonTabs :tabs="3" />

        <SkeletonTableCard
            :rows="10"
            min-width="0"
            :columns="[
                { width: '56px', align: 'center', bar: 'mx-auto h-3 w-5' },
                {},
                { width: '20%' },
                { width: '120px', align: 'center', bar: 'mx-auto h-5 w-16 rounded-lg' },
                { width: '72px', align: 'center', bar: 'mx-auto h-7 w-9 rounded-md' },
            ]"
            :filters="['w-full min-w-0 flex-1 rounded-lg sm:max-w-sm', 'w-40 shrink-0 rounded-lg']"
            filters-class="flex w-full flex-nowrap items-center gap-3"
        />
    </div>
</template>
