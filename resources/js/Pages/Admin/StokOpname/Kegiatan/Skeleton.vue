<script setup lang="ts">
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import SkeletonTableCard from "@/Components/Skeleton/SkeletonTableCard.vue";

/** Skeleton halaman detail identitas Stok Opname (`Admin/StokOpname/Kegiatan/index.vue`). */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" with-breadcrumb with-actions />

        <SkeletonTableCard
            :columns="[
                { width: '56px', align: 'center', bar: 'mx-auto h-3 w-5' },
                { width: '28%' },
                {},
                { width: '18%', align: 'center', bar: 'mx-auto h-5 w-16 rounded-lg' },
                { width: '88px', align: 'center', bar: 'mx-auto h-7 w-9 rounded-md' },
            ]"
        />
    </div>
</template>
