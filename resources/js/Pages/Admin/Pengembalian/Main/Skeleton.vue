<script setup lang="ts">
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import SkeletonTableCard from "@/Components/Skeleton/SkeletonTableCard.vue";

/** Skeleton halaman Pengembalian (`Admin/Pengembalian/Main/index.vue`). */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" />

        <SkeletonTableCard
            :columns="[
                { width: '6%', align: 'left', bar: 'h-3 w-5' },
                {},
                { width: '12%', align: 'left', bar: 'h-3 w-12' },
                { width: '13%' },
                {},
                { width: '16%', align: 'center', bar: 'mx-auto h-5 w-16 rounded-lg' },
                { width: '8%', align: 'right', bar: 'ml-auto h-7 w-9 rounded-md' },
            ]"
            :filters="['w-full rounded-lg sm:w-64']"
        />
    </div>
</template>
