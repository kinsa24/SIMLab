<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import SkeletonTableCard from "@/Components/Skeleton/SkeletonTableCard.vue";

/**
 * Skeleton halaman Request Barang area staf (`Admin/RequestBarang/Main/index.vue`).
 * Hero compact dengan badge antrean di sisi aksi, lalu tabel pengajuan barang
 * (7 kolom) dengan filter pencarian + status + kebutuhan.
 */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" with-actions>
            <template #actions>
                <Skeleton class="h-8 w-40 rounded-lg opacity-20" />
            </template>
        </SkeletonPageHero>

        <SkeletonTableCard
            :rows="10"
            :columns="[
                { width: '4%', align: 'left', bar: 'h-3 w-5' },
                { width: '23%' },
                { width: '26%' },
                { width: '13%' },
                { width: '8%', align: 'right', bar: 'ml-auto h-3 w-6' },
                { width: '16%', align: 'center', bar: 'mx-auto h-5 w-16 rounded-full' },
                { width: '10%', align: 'right', bar: 'ml-auto h-7 w-9 rounded-md' },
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
