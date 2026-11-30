<script setup lang="ts">
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import SkeletonTableCard from "@/Components/Skeleton/SkeletonTableCard.vue";

/** Skeleton halaman Laporan › Inventaris (`Admin/Laporan/Inventaris/index.vue`). */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" with-breadcrumb with-actions />

        <SkeletonTableCard
            :columns="[
                { width: '56px', align: 'center', bar: 'mx-auto h-3 w-5' },
                { width: '10%' },
                { width: '7%' },
                { width: '18%' },
                { width: '12%' },
                { width: '6%', align: 'center', bar: 'mx-auto h-3 w-8' },
                { width: '6%', align: 'center', bar: 'mx-auto h-3 w-6' },
                { width: '12%' },
                { width: '9%', align: 'center', bar: 'mx-auto h-5 w-16 rounded-full' },
                { width: '7%', align: 'center', bar: 'mx-auto h-8 w-8 rounded-md' },
                { width: '10%' },
            ]"
            :filters="['w-full rounded-lg sm:flex-1', 'w-40 rounded-lg', 'w-48 rounded-lg']"
        />
    </div>
</template>