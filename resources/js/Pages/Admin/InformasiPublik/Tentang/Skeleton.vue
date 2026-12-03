<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import SkeletonTabs from "@/Components/Skeleton/SkeletonTabs.vue";

/**
 * Skeleton halaman Informasi Publik › Tentang
 * (`Admin/InformasiPublik/Tentang/Index.vue`).
 */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" />

        <SkeletonTabs :tabs="6" />

        <div class="space-y-6">
            <section
                class="space-y-5 rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900"
            >
                <Skeleton class="h-4 w-32" />

                <div class="space-y-2">
                    <Skeleton class="h-2.5 w-20" />
                    <Skeleton class="h-11 w-full rounded-lg" />
                </div>

                <div class="space-y-2">
                    <Skeleton class="h-2.5 w-24" />
                    <Skeleton class="h-28 w-full rounded-lg" />
                </div>

                <div class="grid gap-5 md:grid-cols-2">
                    <div class="space-y-2">
                        <Skeleton class="h-2.5 w-20" />
                        <Skeleton class="h-40 w-full rounded-lg" />
                    </div>
                    <div class="space-y-2">
                        <Skeleton class="h-2.5 w-20" />
                        <Skeleton class="h-11 w-full rounded-lg" />
                    </div>
                </div>

                <div class="flex justify-end gap-3">
                    <Skeleton class="h-9 w-24 rounded-lg" />
                    <Skeleton class="h-9 w-28 rounded-lg" />
                </div>
            </section>
        </div>
    </div>
</template>
