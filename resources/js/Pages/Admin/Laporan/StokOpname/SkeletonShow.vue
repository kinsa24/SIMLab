<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import SkeletonTableCard from "@/Components/Skeleton/SkeletonTableCard.vue";

/**
 * Skeleton halaman Detail Laporan Stok Opname
 * (`Admin/Laporan/StokOpname/Show.vue`): hero dengan badge status + tombol PDF,
 * tabel 7 kolom, catatan status di footer tabel, lalu tombol kembali.
 */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" with-breadcrumb with-actions>
            <template #actions>
                <Skeleton class="h-7 w-20 rounded-lg opacity-20" />
                <Skeleton class="h-9 w-32 rounded-lg opacity-20" />
            </template>
        </SkeletonPageHero>

        <SkeletonTableCard
            :rows="16"
            :columns="[
                { width: '56px', align: 'center', bar: 'mx-auto h-3 w-5' },
                { width: '18%' },
                { width: '30%' },
                { width: '80px', align: 'center', bar: 'mx-auto h-3 w-8' },
                { width: '90px', align: 'center', bar: 'mx-auto h-3 w-10' },
                { width: '80px', align: 'center', bar: 'mx-auto h-3 w-8' },
                { width: '22%' },
            ]"
        >
            <template #footer-note>
                <Skeleton class="h-2.5 w-full max-w-2xl" />
                <Skeleton class="mt-2 h-2.5 w-3/4 max-w-xl" />
            </template>
        </SkeletonTableCard>

        <div class="flex items-center">
            <Skeleton class="h-10 w-28 rounded-lg" />
        </div>
    </div>
</template>
