<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import SkeletonTableCard from "@/Components/Skeleton/SkeletonTableCard.vue";
import SkeletonTabs from "@/Components/Skeleton/SkeletonTabs.vue";

/**
 * Skeleton halaman Feedback admin (`Admin/Feedback/Main/index.vue`) tab
 * "Feedback": hero, tab, 4 kartu statistik, kartu rekap kepuasan, lalu tabel.
 */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" />

        <SkeletonTabs :tabs="2" />

        <!-- 4 kartu StatCard -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div
                v-for="kartu in 4"
                :key="kartu"
                class="flex items-start justify-between gap-3 rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-5 dark:border-gray-800 dark:bg-gray-900"
            >
                <div class="min-w-0">
                    <Skeleton class="h-2.5 w-24" />
                    <Skeleton class="mt-2 h-7 w-16" />
                    <Skeleton class="mt-1 h-2 w-28" />
                </div>
                <Skeleton class="h-9 w-9 shrink-0 rounded-xl sm:h-10 sm:w-10" />
            </div>
        </div>

        <!-- Rekap kepuasan per kategori -->
        <section class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="flex items-center gap-2.5 border-b border-gray-200 px-4 py-3 dark:border-gray-800">
                <Skeleton class="size-4 shrink-0 rounded" />
                <div class="space-y-1.5">
                    <Skeleton class="h-3 w-52" />
                    <Skeleton class="h-2.5 w-72 max-w-full" />
                </div>
            </div>

            <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                <li
                    v-for="baris in 3"
                    :key="baris"
                    class="flex flex-wrap items-center gap-x-3 gap-y-1.5 px-4 py-3 sm:flex-nowrap"
                >
                    <Skeleton class="h-3 w-40 max-w-full min-w-0 flex-1" />
                    <Skeleton class="h-2 w-full min-w-24 flex-1 rounded-full sm:w-auto" />
                    <Skeleton class="h-3 w-12 shrink-0" />
                    <Skeleton class="h-2.5 w-20 shrink-0" />
                </li>
            </ul>
        </section>

        <SkeletonTableCard
            :rows="10"
            :columns="[
                { width: '30px', align: 'center', bar: 'mx-auto h-3 w-5' },
                { width: '18%' },
                { width: '15%' },
                { width: '130px', align: 'center', bar: 'mx-auto h-5 w-24 rounded-lg' },
                {},
                { width: '170px', align: 'center', bar: 'mx-auto h-3 w-16' },
                { width: '80px', align: 'center', bar: 'mx-auto h-5 w-12 rounded-md' },
            ]"
            :filters="['w-full min-w-0 flex-1 rounded-lg sm:max-w-sm', 'w-40 shrink-0 rounded-lg']"
            filters-class="flex w-full flex-nowrap items-center gap-3"
        >
            <template #mobile>
                <div v-for="baris in 10" :key="baris" class="px-4 py-3.5 sm:px-6">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0 flex-1 space-y-2">
                            <Skeleton class="h-3.5 w-2/3" />
                            <Skeleton class="h-2.5 w-1/2" />
                        </div>
                        <Skeleton class="h-6 w-20 shrink-0 rounded-lg" />
                    </div>

                    <div class="mt-2 flex flex-col items-start gap-1.5">
                        <Skeleton class="h-4 w-24 rounded" />
                        <Skeleton class="h-2.5 w-28" />
                    </div>

                    <Skeleton class="mt-2 h-2.5 w-full max-w-md" />

                    <div class="mt-3 flex items-center justify-between gap-3">
                        <Skeleton class="h-2.5 w-8" />
                        <Skeleton class="h-7 w-20 rounded-md" />
                    </div>
                </div>
            </template>
        </SkeletonTableCard>
    </div>
</template>
