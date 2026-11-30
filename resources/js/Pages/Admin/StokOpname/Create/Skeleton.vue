<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import SkeletonTableCard from "@/Components/Skeleton/SkeletonTableCard.vue";
import SkeletonTabs from "@/Components/Skeleton/SkeletonTabs.vue";

/**
 * Skeleton halaman Stok Opname Baru (`Admin/StokOpname/Create/index.vue`):
 * hero + tab barang baru/barang sisa + tabel item (filter identitas &
 * pencarian) + baris tombol (Kembali di kiri, Simpan Draft & Finalisasi di kanan).
 */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" with-breadcrumb />

        <SkeletonTabs :tabs="2" />

        <div class="space-y-6">
            <SkeletonTableCard
                :columns="[
                    { width: '48px', align: 'center', bar: 'mx-auto h-3 w-5' },
                    {},
                    { width: '96px', align: 'center' },
                    { width: '112px', align: 'center' },
                    { width: '128px', align: 'center' },
                    { width: '80px', align: 'center' },
                    { width: '220px' },
                ]"
                :filters="[
                    'w-full rounded-lg sm:w-56',
                    'w-full rounded-lg sm:w-48',
                    'w-full rounded-lg sm:w-48',
                    'w-full rounded-lg sm:flex-1',
                ]"
                min-width="58rem"
            />

            <div class="flex items-center justify-between gap-3">
                <Skeleton class="h-9 w-24 rounded-lg" />

                <div class="flex gap-3">
                    <Skeleton class="h-9 w-32 rounded-lg" />
                    <Skeleton class="h-9 w-28 rounded-lg" />
                </div>
            </div>
        </div>
    </div>
</template>