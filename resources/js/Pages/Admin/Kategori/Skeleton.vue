<script setup lang="ts">
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import SkeletonTableCard from "@/Components/Skeleton/SkeletonTableCard.vue";

/** Skeleton halaman Master Data › Kategori (`Admin/Kategori/index.vue`). */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" with-breadcrumb with-actions />

        <SkeletonTableCard
            :rows="10"
            min-width="0"
            :columns="[
                { width: '56px', align: 'center', bar: 'mx-auto h-3 w-5' },
                {},
                {},
                { width: '72px', align: 'center', bar: 'mx-auto h-7 w-9 rounded-md' },
            ]"
            :filters="['w-full rounded-lg xl:max-w-[430px]']"
        />
    </div>
</template>
