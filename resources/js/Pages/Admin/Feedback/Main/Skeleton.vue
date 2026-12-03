<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import SkeletonTableCard from "@/Components/Skeleton/SkeletonTableCard.vue";
import SkeletonTabs from "@/Components/Skeleton/SkeletonTabs.vue";

/** Skeleton halaman Feedback admin (`Admin/Feedback/Main/index.vue`). */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" />

        <SkeletonTabs :tabs="2" />

        <!-- 4 kartu ringkasan -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <Skeleton v-for="kartu in 4" :key="kartu" class="h-24 w-full rounded-lg" />
        </div>

        <!-- Rekap kepuasan per kategori -->
        <Skeleton class="h-40 w-full rounded-lg" />

        <SkeletonTableCard
            min-width="0"
            :columns="[
                { width: '30px', align: 'center', bar: 'mx-auto h-3 w-5' },
                { width: '18%' },
                { width: '15%' },
                { width: '130px', align: 'center', bar: 'mx-auto h-5 w-24 rounded-lg' },
                {},
                { width: '170px', align: 'center', bar: 'mx-auto h-3 w-16' },
                { width: '80px', align: 'center', bar: 'mx-auto h-5 w-12 rounded-md' },
            ]"
            :filters="['w-full rounded-lg sm:max-w-sm', 'w-40 rounded-lg']"
        />
    </div>
</template>
