<script setup lang="ts">
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import SkeletonTableCard from "@/Components/Skeleton/SkeletonTableCard.vue";

/** Skeleton halaman Laporan › Stok Opname (`Admin/Laporan/StokOpname/index.vue`). */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" with-breadcrumb />

        <SkeletonTableCard
            :rows="16"
            :columns="[
                { width: '56px', align: 'center', bar: 'mx-auto h-3 w-5' },
                { width: '26%' },
                { width: '24%' },
                { width: '110px', align: 'center', bar: 'mx-auto h-3 w-10' },
                { width: '130px', align: 'center', bar: 'mx-auto h-5 w-20 rounded-lg' },
                { width: '80px', align: 'center', bar: 'mx-auto h-7 w-9 rounded-md' },
            ]"
            :filters="['w-full rounded-lg xl:max-w-[430px]']"
        />
    </div>
</template>
