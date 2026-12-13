<script setup lang="ts">
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import SkeletonTableCard from "@/Components/Skeleton/SkeletonTableCard.vue";

/** Skeleton halaman Pengembalian (`Admin/Pengembalian/Main/index.vue`). */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" />

        <SkeletonTableCard
            :rows="10"
            :columns="[
                { width: '56px', align: 'left', bar: 'h-3 w-5' },
                { width: '24%', align: 'left' },
                { width: '110px', align: 'left', bar: 'h-3 w-12' },
                { width: '140px', align: 'left' },
                {},
                { width: '150px', align: 'center', bar: 'mx-auto h-5 w-24 rounded-lg' },
                { width: '72px', align: 'right', bar: 'ml-auto h-7 w-9 rounded-md' },
            ]"
            :filters="['w-full rounded-lg xl:max-w-[430px]']"
        />
    </div>
</template>
