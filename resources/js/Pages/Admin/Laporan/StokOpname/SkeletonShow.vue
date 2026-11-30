<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import SkeletonTableCard from "@/Components/Skeleton/SkeletonTableCard.vue";

/**
 * Skeleton halaman Detail Laporan Stok Opname
 * (`Admin/Laporan/StokOpname/Show.vue`): hero + tabel + baris catatan.
 */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" with-breadcrumb with-actions />

        <SkeletonTableCard
            :columns="[
                { width: '56px', align: 'center', bar: 'mx-auto h-3 w-5' },
                {},
                {},
                { width: '96px', align: 'center', bar: 'mx-auto h-3 w-8' },
                { width: '96px', align: 'center', bar: 'mx-auto h-3 w-8' },
                { width: '96px', align: 'center', bar: 'mx-auto h-3 w-8' },
                {},
            ]"
            min-width="64rem"
        />

        <div class="flex items-center gap-3">
            <Skeleton class="h-9 w-28 rounded-lg" />
            <Skeleton class="h-9 w-36 rounded-lg" />
        </div>
    </div>
</template>
