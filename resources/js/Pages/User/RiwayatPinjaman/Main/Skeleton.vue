<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";

/**
 * Skeleton halaman Riwayat Pinjaman
 * (`User/RiwayatPinjaman/Main/index.vue`): hero compact + grid dua kolom
 * (daftar pengajuan di kiri, panel detail di kanan). Di mobile hanya kolom
 * daftar yang tampil; detail dibuka sebagai halaman terpisah.
 */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" />

        <div class="grid min-w-0 gap-5 lg:grid-cols-[minmax(0,20rem)_minmax(0,1fr)] lg:items-start">
            <!-- DaftarPengajuan -->
            <div class="min-w-0 overflow-hidden rounded-lg border border-border bg-card">
                <!-- Pencarian -->
                <div class="border-b border-border px-4 py-3 sm:px-5">
                    <Skeleton class="h-9 w-full rounded-md" />
                </div>

                <!-- Daftar kartu pengajuan -->
                <ul class="space-y-2 p-3 sm:p-4">
                    <li v-for="item in 4" :key="item">
                        <div class="flex min-w-0 flex-col overflow-hidden rounded-lg border border-border bg-card">
                            <div class="flex items-start justify-between gap-3 px-4 pt-3">
                                <Skeleton class="h-3.5 w-32" />
                                <Skeleton class="h-5 w-16 rounded-full" />
                            </div>

                            <div class="mt-1 flex items-center gap-1.5 px-4 pb-3">
                                <Skeleton class="h-2.5 w-20" />
                                <Skeleton class="h-2.5 w-14" />
                            </div>

                            <div class="flex items-center justify-between border-t border-border px-4 py-2">
                                <Skeleton class="h-2.5 w-16" />
                                <Skeleton class="size-3.5 rounded" />
                            </div>
                        </div>
                    </li>
                </ul>
            </div>

            <!-- DetailPanel: desktop, kondisi awal belum ada pengajuan dipilih. -->
            <section class="hidden min-w-0 lg:block" aria-hidden="true">
                <div
                    class="flex flex-col items-center gap-2 rounded-lg border border-dashed border-gray-200 bg-white py-16 text-center dark:border-gray-800 dark:bg-gray-900"
                >
                    <Skeleton class="h-8 w-8 rounded" />
                    <Skeleton class="h-2.5 w-48 max-w-full" />
                </div>
            </section>
        </div>
    </div>
</template>