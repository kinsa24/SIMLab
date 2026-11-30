<script setup lang="ts">
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import SkeletonTableCard from "@/Components/Skeleton/SkeletonTableCard.vue";

/** Skeleton halaman Laporan › Pengadaan (`Admin/Laporan/Pengadaan/index.vue`). */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" with-breadcrumb />

        <SkeletonTableCard
            :columns="[
                { width: '56px', align: 'center', bar: 'mx-auto h-3 w-5' },
                { width: '140px' },
                {},
                {},
                { width: '120px', align: 'center', bar: 'mx-auto h-3 w-10' },
                { width: '120px', align: 'center', bar: 'mx-auto h-3 w-10' },
                { width: '88px', align: 'center', bar: 'mx-auto h-7 w-9 rounded-md' },
            ]"
            :filters="['w-full rounded-lg sm:flex-1', 'w-full rounded-lg sm:w-44', 'w-full rounded-lg sm:w-52']"
        />
    </div>
</template>
