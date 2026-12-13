<script setup lang="ts">
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import SkeletonTableCard from "@/Components/Skeleton/SkeletonTableCard.vue";

/**
 * Skeleton halaman Master Data › Data Inventaris (`Admin/Inventaris/index.vue`).
 * Hero compact dengan tombol aksi, lalu tabel register aset (11 kolom) dengan
 * baris filter pencarian + dua dropdown.
 */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" with-breadcrumb with-actions />

        <SkeletonTableCard
            :rows="10"
            min-width="76rem"
            :columns="[
                { width: '56px', align: 'center', bar: 'mx-auto h-3 w-5' },
                { width: '10%' },
                { width: '7%' },
                { width: '18%' },
                { width: '14%' },
                { width: '7%', align: 'center', bar: 'mx-auto h-3 w-8' },
                { width: '7%', align: 'right', bar: 'ml-auto h-3 w-6' },
                { width: '13%' },
                { width: '9%', align: 'center', bar: 'mx-auto h-5 w-14 rounded-lg' },
                { width: '7%', align: 'center', bar: 'mx-auto h-7 w-7 rounded-md' },
                { width: '72px', align: 'center', bar: 'mx-auto h-7 w-9 rounded-md' },
            ]"
            :filters="[
                'w-full min-w-0 flex-1 rounded-lg sm:max-w-sm',
                'w-40 shrink-0 rounded-lg',
                'w-40 shrink-0 rounded-lg',
            ]"
            filters-class="flex w-full flex-nowrap items-center gap-3"
        />
    </div>
</template>