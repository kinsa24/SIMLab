<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import SkeletonTableCard from "@/Components/Skeleton/SkeletonTableCard.vue";

/**
 * Skeleton halaman Detail Pengadaan (`Admin/Pengadaan/DetailPengadaan/index.vue`)
 * mode "selesai": hero + tombol Generate, kartu informasi 6 kolom, strip status,
 * tabel barang read-only (6 kolom) dengan filter, tombol Kembali, lalu label audit.
 */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" with-breadcrumb with-actions :with-subtitle="false" />

        <div class="space-y-6">
            <!-- InfoFormCard (mode view): 6 kolom label + nilai -->
            <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="grid grid-cols-2 gap-x-10 gap-y-5 sm:grid-cols-3 xl:grid-cols-6 xl:gap-x-12">
                    <div v-for="bidang in 6" :key="bidang" class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <Skeleton class="size-3.5 shrink-0 rounded" />
                            <Skeleton class="h-2.5 w-20" />
                        </div>
                        <Skeleton v-if="bidang === 6" class="mt-1.5 h-6 w-16 rounded-lg" />
                        <Skeleton v-else class="mt-1.5 ml-5 h-3.5 w-24 max-w-full" />
                    </div>
                </div>
            </div>

            <!-- StatusBox -->
            <div
                class="w-full rounded-lg border border-gray-200 bg-white px-4 py-3 shadow-sm dark:border-gray-800 dark:bg-gray-900"
            >
                <Skeleton class="h-3 w-40" />
                <Skeleton class="mt-2 h-2.5 w-72 max-w-full" />
            </div>

            <!-- ItemsTable (selesai, 6 kolom) + filter -->
            <SkeletonTableCard
                :columns="[
                    { width: '56px', align: 'center', bar: 'mx-auto h-3 w-5' },
                    { width: '28%' },
                    { width: '21%' },
                    { width: '18%' },
                    { align: 'center', bar: 'mx-auto h-5 w-12 rounded-full' },
                    { width: '16%' },
                ]"
                :filters="['w-full rounded-lg sm:flex-1', 'ml-auto h-11 w-28 rounded-lg']"
            >
                <template #after-filters>
                    <Skeleton class="h-2.5 w-40" />
                </template>

                <template #mobile>
                    <div
                        v-for="item in 6"
                        :key="item"
                        class="flex items-start gap-3 px-4 py-3.5 sm:px-6"
                    >
                        <div class="min-w-0 flex-1 space-y-2">
                            <Skeleton class="h-3.5 w-2/3" />
                            <div class="flex flex-wrap gap-1.5">
                                <Skeleton class="h-4 w-16 rounded" />
                                <Skeleton class="h-4 w-14 rounded" />
                            </div>
                            <Skeleton class="h-2.5 w-24" />
                        </div>
                        <Skeleton class="h-6 w-12 shrink-0 rounded-full" />
                    </div>
                </template>
            </SkeletonTableCard>

            <!-- Tombol Kembali -->
            <Skeleton class="h-9 w-24 rounded-lg" />

            <!-- AuditLabel -->
            <Skeleton class="h-2.5 w-52 max-w-full" />
        </div>
    </div>
</template>