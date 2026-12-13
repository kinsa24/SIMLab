<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";

/**
 * Skeleton halaman Detail Pinjaman
 * (`User/RiwayatPinjaman/Detail/index.vue`): hero compact (polos) yang ditimpa
 * kartu detail (`DetailPanel.vue`) — judul + status, grid informasi, catatan,
 * daftar barang, timeline status, dan footer aksi. Di mobile hero diisi
 * breadcrumb di atas dan tombol kembali di bawahnya (tersusun vertikal).
 */
</script>

<template>
    <div class="font-sans lg:space-y-6" aria-hidden="true">
        <div class="relative">
            <SkeletonPageHero variant="compact" blank />

            <!-- Breadcrumb + tombol kembali, rata kiri di ruang kosong hero -->
            <div class="absolute inset-x-0 top-6 flex flex-col items-start gap-2 pl-4 pr-4 lg:hidden">
                <div class="flex items-center gap-1.5">
                    <Skeleton class="h-3 w-24 rounded opacity-20" />
                    <Skeleton class="h-3 w-3 rounded opacity-20" />
                    <Skeleton class="h-3 w-12 rounded opacity-20" />
                </div>
                <Skeleton class="h-5 w-20 rounded opacity-20" />
            </div>
        </div>

        <div class="relative z-10 -mt-10 lg:mt-0">
            <div class="overflow-hidden rounded-lg border border-border bg-card">
                <!-- Judul + status -->
                <div class="flex flex-wrap items-center gap-2.5 px-5 py-4">
                    <Skeleton class="h-4 w-44" />
                    <Skeleton class="h-5 w-24 rounded-full" />
                </div>

                <!-- Informasi peminjaman -->
                <div class="px-5 py-4">
                    <div
                        class="grid grid-cols-2 gap-x-6 gap-y-5 rounded-xl border border-gray-200 px-5 py-4 lg:grid-cols-4 dark:border-gray-800"
                    >
                        <div v-for="info in 4" :key="info" class="min-w-0">
                            <Skeleton class="h-2.5 w-20 max-w-full" />
                            <Skeleton class="mt-1.5 ml-5 h-3 w-24 max-w-full" />
                        </div>
                    </div>
                </div>

                <!-- Catatan -->
                <div class="space-y-3 border-t border-border px-5 py-4">
                    <Skeleton class="h-10 w-full rounded-xl" />
                </div>

                <!-- Daftar barang (BarangDipinjam) -->
                <div class="space-y-2 border-t border-gray-100 px-5 py-4 dark:border-gray-800">
                    <Skeleton class="h-3 w-16" />
                    <div
                        v-for="barang in 3"
                        :key="barang"
                        class="flex min-w-0 flex-col gap-2 rounded-xl border border-gray-200 px-3.5 py-2.5 sm:flex-row sm:items-center sm:justify-between sm:gap-3 dark:border-gray-800"
                    >
                        <div class="min-w-0 space-y-1.5">
                            <Skeleton class="h-3 w-2/3" />
                            <Skeleton class="h-2.5 w-1/3" />
                        </div>
                        <div class="flex items-center gap-3">
                            <Skeleton class="h-3 w-12" />
                            <Skeleton class="h-5 w-16 rounded-full" />
                        </div>
                    </div>
                </div>

                <!-- Timeline status (PerjalananStatus) -->
                <div class="border-t border-border px-5 pt-4 pb-4">
                    <ol class="flex w-full min-w-0 items-start">
                        <li v-for="langkah in 4" :key="langkah" class="relative min-w-0 flex-1 text-center">
                            <div class="flex justify-center">
                                <Skeleton class="size-7 rounded-full" />
                            </div>
                            <Skeleton class="mx-auto mt-2.5 h-2.5 w-16 max-w-full" />
                        </li>
                    </ol>
                </div>

                <!-- Footer aksi -->
                <div
                    class="flex flex-col-reverse gap-2 border-t border-border bg-muted/40 px-5 py-4 sm:flex-row sm:justify-end"
                >
                    <Skeleton class="h-9 w-full rounded-md sm:w-28" />
                    <Skeleton class="h-9 w-full rounded-md sm:w-32" />
                </div>
            </div>
        </div>
    </div>
</template>