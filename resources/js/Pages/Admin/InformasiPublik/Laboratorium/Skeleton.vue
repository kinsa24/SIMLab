<script setup lang="ts">
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import SkeletonTableCard from "@/Components/Skeleton/SkeletonTableCard.vue";
import SkeletonTabs from "@/Components/Skeleton/SkeletonTabs.vue";

/** Skeleton halaman Informasi Publik › Laboratorium (`Admin/InformasiPublik/Laboratorium/index.vue`). */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" with-actions />

        <SkeletonTabs :tabs="6" />

        <SkeletonTableCard
            :rows="10"
            min-width="48rem"
            :columns="[
                { width: '56px', align: 'center', bar: 'mx-auto h-3 w-5' },
                {},
                {},
                { width: '80px', align: 'center', bar: 'mx-auto h-3 w-5' },
                { width: '120px', align: 'center', bar: 'mx-auto h-10 w-16 rounded-md' },
                { width: '72px', align: 'center', bar: 'mx-auto h-7 w-9 rounded-md' },
            ]"
            :filters="['w-full rounded-lg xl:max-w-[430px]']"
        />
    </div>
</template>
