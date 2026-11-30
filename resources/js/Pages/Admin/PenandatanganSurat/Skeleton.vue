<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";

/**
 * Skeleton halaman Master Data › Penandatangan Surat
 * (`Admin/PenandatanganSurat/index.vue`): hero compact, lalu grid dua kolom
 * di lg — pemilih jenis surat di sidebar 280px, dan satu kartu per slot
 * penandatangan di kanan, ditutup baris tombol Preview/Simpan.
 */
</script>

<template>
    <div class="font-sans space-y-5" aria-hidden="true">
        <SkeletonPageHero variant="compact" with-breadcrumb />

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-[280px_minmax(0,1fr)] lg:items-start">
            <!-- Kiri: pilihan jenis surat -->
            <aside class="rounded-lg border border-gray-300 p-4 dark:border-gray-700">
                <Skeleton class="h-2.5 w-20" />
                <Skeleton class="mt-1.5 h-11 w-full rounded-lg" />
            </aside>

            <!-- Kanan: kartu per slot penandatangan -->
            <div class="min-w-0 space-y-6">
                <section
                    v-for="slot in 3"
                    :key="slot"
                    class="min-w-0 rounded-lg border border-gray-300 p-4 sm:p-5 dark:border-gray-700"
                >
                    <Skeleton class="mb-4 h-4 w-36" />

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-12">
                        <div class="space-y-2 sm:col-span-2 xl:col-span-5">
                            <Skeleton class="h-2.5 w-16" />
                            <Skeleton class="h-11 w-full rounded-lg" />
                        </div>

                        <div class="space-y-2 xl:col-span-4">
                            <Skeleton class="h-2.5 w-14" />
                            <Skeleton class="h-11 w-full rounded-lg" />
                        </div>

                        <div class="space-y-2 xl:col-span-3">
                            <Skeleton class="h-2.5 w-10" />
                            <Skeleton class="h-11 w-full rounded-lg" />
                        </div>

                        <!-- Alamat: hanya slot dengan memakai_alamat (2 slot pertama) -->
                        <div v-if="slot <= 2" class="space-y-2 sm:col-span-2 xl:col-span-12">
                            <Skeleton class="h-2.5 w-16" />
                            <Skeleton class="h-11 w-full rounded-lg" />
                        </div>
                    </div>
                </section>

                <!-- Aksi -->
                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <Skeleton class="h-9 w-full rounded-lg sm:w-32" />
                    <Skeleton class="h-9 w-full rounded-lg sm:w-28" />
                </div>
            </div>
        </div>
    </div>
</template>