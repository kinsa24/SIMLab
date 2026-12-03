<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import SkeletonTabs from "@/Components/Skeleton/SkeletonTabs.vue";

const KARTU = [
    { judul: "w-20", bidang: 4 },
    { judul: "w-24", bidang: 4 },
    { judul: "w-20", bidang: 6 },
];

/**
 * Skeleton halaman Informasi Publik › Hero & Footer
 * (`Admin/InformasiPublik/Pengaturan/Index.vue`).
 *
 * Tiga kartu seksi (Hero, Layanan, Footer) dengan grid dua kolom berisi
 * label + input setinggi kontrol asli (`h-11`).
 */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" />

        <SkeletonTabs :tabs="6" />

        <div class="space-y-6">
            <section
                v-for="(kartu, index) in KARTU"
                :key="index"
                class="space-y-5 rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900"
            >
                <Skeleton class="h-4 w-24" :class="kartu.judul" />

                <div class="grid gap-5 md:grid-cols-2">
                    <div v-for="bidang in kartu.bidang" :key="bidang" class="space-y-2">
                        <Skeleton class="h-2.5 w-20" />
                        <Skeleton class="h-11 w-full rounded-lg" />
                    </div>
                </div>
            </section>
        </div>
    </div>
</template>
