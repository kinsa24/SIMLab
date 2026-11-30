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

            <!-- DetailPanel: hanya desktop. -->
            <section class="hidden min-w-0 overflow-hidden rounded-lg border border-border bg-card lg:block">
                <!-- Judul + status -->
                <div class="flex flex-wrap items-center gap-2.5 px-5 py-4">
                    <Skeleton class="h-4 w-40" />
                    <Skeleton class="h-5 w-20 rounded-full" />
                </div>

                <!-- Informasi Peminjaman: 2 kolom di mobile, 4 kolom di desktop -->
                <div class="px-5 py-4">
                    <dl
                        class="grid grid-cols-2 gap-x-6 gap-y-5 rounded-xl border border-gray-200 px-5 py-4 lg:grid-cols-4 dark:border-gray-800"
                    >
                        <div v-for="info in 4" :key="info" class="min-w-0">
                            <Skeleton class="h-3 w-24 max-w-full" />
                            <Skeleton class="mt-1.5 ml-5 h-3.5 w-16 max-w-full" />
                        </div>
                    </dl>
                </div>

                <!-- Catatan / info -->
                <div class="space-y-3 border-t border-border px-5 py-4">
                    <Skeleton class="h-10 w-full rounded-xl" />
                </div>

                <!-- BarangDipinjam -->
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

                <!-- PerjalananStatus -->
                <div class="border-t border-border px-5 py-4">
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
                <div class="flex flex-col-reverse gap-2 border-t border-border bg-muted/40 px-5 py-4 sm:flex-row sm:justify-end">
                    <Skeleton class="h-9 w-full rounded-md sm:w-32" />
                </div>
            </section>
        </div>
    </div>
</template>