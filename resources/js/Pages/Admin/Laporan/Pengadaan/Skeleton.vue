<script setup lang="ts">
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import SkeletonTableCard from "@/Components/Skeleton/SkeletonTableCard.vue";

/** Skeleton halaman Laporan › Pengadaan (`Admin/Laporan/Pengadaan/index.vue`). */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" with-breadcrumb />

        <SkeletonTableCard
            :rows="15"
            :columns="[
                { width: '56px', align: 'center', bar: 'mx-auto h-3 w-5' },
                { width: '16%' },
                { width: '18%' },
                { width: '18%' },
                { width: '12%', align: 'center', bar: 'mx-auto h-3 w-8' },
                { width: '12%', align: 'center', bar: 'mx-auto h-3 w-8' },
                { width: '92px', align: 'center', bar: 'mx-auto h-7 w-9 rounded-md' },
            ]"
            :filters="['w-full rounded-lg sm:flex-1', 'w-full rounded-lg sm:w-44 sm:shrink-0', 'w-full rounded-lg sm:w-52 sm:shrink-0']"
            filters-class="flex w-full flex-col gap-2 sm:flex-row sm:items-center sm:gap-3"
        />
    </div>
</template>
