<script setup lang="ts">
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import SkeletonTableCard from "@/Components/Skeleton/SkeletonTableCard.vue";
import SkeletonTabs from "@/Components/Skeleton/SkeletonTabs.vue";

/** Skeleton halaman Settings › Kelola User › Mahasiswa (`Admin/User/Mahasiswa/index.vue`). */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" with-actions />

        <SkeletonTabs :tabs="3" />

        <SkeletonTableCard
            :columns="[
                { width: '56px', align: 'center', bar: 'mx-auto h-3 w-5' },
                {},
                {},
                {},
                { width: '104px', align: 'center', bar: 'mx-auto h-5 w-16 rounded-lg' },
                { width: '72px', align: 'center', bar: 'mx-auto h-7 w-9 rounded-md' },
            ]"
            :filters="['w-full rounded-lg sm:w-64', 'w-40 rounded-lg']"
        />
    </div>
</template>
