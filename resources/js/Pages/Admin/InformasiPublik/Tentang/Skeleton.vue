<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import SkeletonTabs from "@/Components/Skeleton/SkeletonTabs.vue";

/**
 * Skeleton halaman Informasi Publik › Tentang
 * (`Admin/InformasiPublik/Tentang/index.vue`).
 *
 * Satu kartu seksi: kolom kiri judul + deskripsi panjang, kolom kanan
 * pratinjau gambar 4:3 + input berkas, lalu label audit dan tombol simpan.
 */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" />

        <SkeletonTabs :tabs="6" />

        <div class="space-y-6">
            <section class="space-y-5 rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
                <div>
                    <Skeleton class="h-4 w-32" />
                    <div class="mt-2 space-y-1.5">
                        <Skeleton class="h-2.5 w-full max-w-2xl" />
                        <Skeleton class="h-2.5 w-2/3 max-w-xl" />
                    </div>
                </div>

                <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
                    <div class="space-y-4">
                        <div class="space-y-2">
                            <Skeleton class="h-2.5 w-12" />
                            <Skeleton class="h-11 w-full rounded-lg" />
                        </div>

                        <div class="space-y-2">
                            <Skeleton class="h-2.5 w-20" />
                            <Skeleton class="h-60 w-full rounded-lg" />
                            <Skeleton class="h-2.5 w-28" />
                        </div>
                    </div>

                    <div>
                        <Skeleton class="h-2.5 w-14" />
                        <Skeleton class="mt-1.5 aspect-[4/3] w-full rounded-xl" />

                        <Skeleton class="mt-3 h-10 w-full rounded-lg" />
                        <Skeleton class="mt-2 h-2.5 w-full max-w-xs" />
                        <Skeleton class="mt-2 h-8 w-28 rounded-lg" />
                    </div>
                </div>
            </section>

            <Skeleton class="h-2.5 w-44" />

            <div class="flex justify-end">
                <Skeleton class="h-10 w-24 rounded-lg" />
            </div>
        </div>
    </div>
</template>
