<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import SkeletonTableCard from "@/Components/Skeleton/SkeletonTableCard.vue";

/** Skeleton halaman Laporan › Inventaris (`Admin/Laporan/Inventaris/index.vue`). */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" with-breadcrumb with-actions>
            <template #actions>
                <Skeleton class="h-9 w-24 rounded-lg opacity-20" />
                <Skeleton class="h-9 w-32 rounded-lg opacity-20" />
            </template>
        </SkeletonPageHero>

        <SkeletonTableCard
            :rows="10"
            min-width="72rem"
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
            :filters="['w-full rounded-lg sm:flex-1', 'w-40 shrink-0 rounded-lg', 'w-48 shrink-0 rounded-lg']"
            filters-class="flex w-full flex-col gap-3 sm:flex-row sm:items-center"
        />
    </div>
</template>
