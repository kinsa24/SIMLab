<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import SkeletonTableCard from "@/Components/Skeleton/SkeletonTableCard.vue";

/**
 * Skeleton halaman Master Data › Data Alat & Bahan (`Admin/Barang/index.vue`).
 * Hero full + 4 kartu statistik yang menimpa tepi bawah hero, lalu tabel.
 */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <div>
            <SkeletonPageHero variant="full" with-breadcrumb with-actions>
                <template #actions>
                    <Skeleton class="h-9 w-24 rounded-lg opacity-20" />
                    <Skeleton class="h-9 w-28 rounded-lg opacity-20" />
                </template>
            </SkeletonPageHero>

            <div class="relative z-10 -mt-12 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                <!-- 3 kartu StatCard -->
                <div
                    v-for="kartu in 3"
                    :key="kartu"
                    class="flex items-start justify-between gap-3 rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-5 dark:border-gray-800 dark:bg-gray-900"
                >
                    <div class="min-w-0">
                        <Skeleton class="h-2.5 w-20" />
                        <Skeleton class="mt-2 h-9 w-14" />
                        <Skeleton class="mt-2 h-2.5 w-24" />
                    </div>
                    <Skeleton class="h-9 w-9 shrink-0 rounded-xl sm:h-10 sm:w-10" />
                </div>

                <!-- Kartu stok menipis -->
                <div
                    class="flex flex-col justify-between gap-3 rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-5 dark:border-gray-800 dark:bg-gray-900"
                >
                    <div class="flex items-center justify-between gap-2">
                        <Skeleton class="h-2.5 w-24" />
                        <Skeleton class="h-9 w-9 shrink-0 rounded-xl" />
                    </div>
                    <Skeleton class="h-2 w-full rounded-full" />
                    <div class="flex items-center justify-between gap-2">
                        <Skeleton class="h-2 w-12" />
                        <Skeleton class="h-2 w-12" />
                    </div>
                </div>
            </div>
        </div>

        <SkeletonTableCard
            :rows="16"
            min-width="64rem"
            :columns="[
                { width: '56px', align: 'center', bar: 'mx-auto h-3 w-5' },
                { width: '26%' },
                { width: '18%' },
                { width: '18%' },
                { width: '104px', align: 'center', bar: 'mx-auto h-3 w-10' },
                { width: '104px', align: 'center', bar: 'mx-auto h-3 w-10' },
                { width: '120px', align: 'center', bar: 'mx-auto h-9 w-14 rounded-md' },
                { width: '72px', align: 'center', bar: 'mx-auto h-7 w-9 rounded-md' },
            ]"
            :filters="['w-full rounded-lg sm:flex-1', 'ml-auto h-11 w-28 rounded-lg']"
        >
            <template #after-filters>
                <Skeleton class="h-2.5 w-40" />
            </template>

            <template #mobile>
                <div v-for="item in 16" :key="item" class="flex items-start gap-3 px-4 py-3.5 sm:px-6">
                    <Skeleton class="h-12 w-16 shrink-0 rounded-md" />

                    <div class="min-w-0 flex-1 space-y-2">
                        <Skeleton class="h-3.5 w-2/3" />
                        <div class="flex flex-wrap gap-1.5">
                            <Skeleton class="h-4 w-16 rounded" />
                            <Skeleton class="h-4 w-14 rounded" />
                        </div>
                        <Skeleton class="h-2.5 w-28" />
                    </div>

                    <div class="flex shrink-0 flex-col items-end gap-1.5">
                        <Skeleton class="h-4 w-20 rounded" />
                        <Skeleton class="h-4 w-20 rounded" />
                        <Skeleton class="h-7 w-9 rounded-md" />
                    </div>
                </div>
            </template>
        </SkeletonTableCard>
    </div>
</template>
