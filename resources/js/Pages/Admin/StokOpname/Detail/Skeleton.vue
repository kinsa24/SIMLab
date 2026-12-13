<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import SkeletonTableCard from "@/Components/Skeleton/SkeletonTableCard.vue";
import SkeletonTabs from "@/Components/Skeleton/SkeletonTabs.vue";

/**
 * Skeleton halaman Detail Stok Opname (`Admin/StokOpname/Detail/index.vue`):
 * hero + strip status + tab barang baru/barang sisa + tabel item + baris
 * tombol aksi (Kembali di kiri, Simpan Perubahan & Finalisasi di kanan),
 * lalu label audit kecil di bawahnya.
 */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" with-breadcrumb :with-subtitle="false">
            <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-2">
                <Skeleton class="h-3 w-16 rounded opacity-20" />
                <div class="flex flex-wrap items-center gap-1.5">
                    <Skeleton class="h-6 w-20 rounded-lg opacity-20" />
                    <Skeleton class="h-6 w-28 rounded-lg opacity-20" />
                    <Skeleton class="h-6 w-20 rounded-lg opacity-20" />
                </div>
            </div>
        </SkeletonPageHero>

        <div
            class="w-full rounded-xl border border-gray-200 bg-white px-4 py-3 shadow-sm dark:border-gray-800 dark:bg-gray-900"
        >
            <Skeleton class="h-3 w-40" />
            <Skeleton class="mt-2 h-2.5 w-72 max-w-full" />
        </div>

        <SkeletonTabs :tabs="2" />

        <SkeletonTableCard
            :rows="16"
            :columns="[
                { width: '48px', align: 'center', bar: 'mx-auto h-3 w-5' },
                {},
                { width: '96px', align: 'center' },
                { width: '104px', align: 'center' },
                { width: '132px', align: 'center' },
                { width: '72px', align: 'center' },
                { width: '104px', align: 'center', bar: 'mx-auto h-5 w-16 rounded-full' },
                { width: '190px' },
            ]"
            :filters="['w-full rounded-lg sm:flex-1', 'w-full rounded-lg sm:w-44', 'h-11 w-28 shrink-0 rounded-lg']"
            filters-class="flex w-full flex-col gap-3 sm:flex-row sm:items-center"
            min-width="58rem"
        >
            <template #after-filters>
                <Skeleton class="h-2.5 w-40" />
            </template>
        </SkeletonTableCard>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <Skeleton class="h-9 w-24 rounded-lg" />

            <div class="flex items-center gap-3">
                <Skeleton class="h-9 w-36 rounded-lg" />
                <Skeleton class="h-9 w-28 rounded-lg" />
            </div>
        </div>

        <Skeleton class="h-2.5 w-52 max-w-full" />
    </div>
</template>