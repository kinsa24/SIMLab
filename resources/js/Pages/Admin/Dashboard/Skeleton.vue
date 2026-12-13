<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import AktivitasPeminjamanPanelSkeleton from "./AktivitasPeminjamanPanelSkeleton.vue";
import GrafikFeedbackCardSkeleton from "./GrafikFeedbackCardSkeleton.vue";
import GrafikPeminjamanCardSkeleton from "./GrafikPeminjamanCardSkeleton.vue";
import RecentLoanTableSkeleton from "./RecentLoanTableSkeleton.vue";

/**
 * Skeleton halaman Dashboard Admin (dipakai juga oleh laboran).
 *
 * Struktur, grid, dan tinggi kartu disalin dari `index.vue` supaya tidak ada
 * pergeseran layout saat isi asli muncul. Dipakai dua jalur:
 * - navigasi Inertia (lewat registry skeleton), dan
 * - fallback `<Deferred>` untuk prop grafik/aktivitas/loans.
 */
</script>

<template>
    <div class="font-sans space-y-3" aria-hidden="true">
        <!-- Hero + 4 kartu (overlap tepi bawah hero, sama seperti halaman asli) -->
        <div>
            <SkeletonPageHero variant="full" with-actions actions-first-on-mobile subtitle-class="mt-1">
                <template #actions>
                    <Skeleton class="h-7 w-24 rounded-lg opacity-20" />
                </template>
            </SkeletonPageHero>

            <div class="relative z-10 -mt-12 grid grid-cols-2 gap-3 lg:grid-cols-4">
                <!-- Kartu 1: Peminjaman Bulan Ini (nilai + pill perbandingan) -->
                <div
                    class="flex h-full flex-col rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-5 dark:border-gray-800 dark:bg-gray-900"
                >
                    <div class="flex items-center justify-between">
                        <Skeleton class="h-4 w-32" />
                        <Skeleton class="h-9 w-9 shrink-0 rounded-lg" />
                    </div>

                    <Skeleton class="mt-0.5 h-6 w-14" />

                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <Skeleton class="h-5 w-14 rounded-full" />
                        <Skeleton class="h-2.5 w-24" />
                    </div>
                </div>

                <!-- Kartu 2: Pengajuan Peminjaman (nilai + keterangan antrean) -->
                <div
                    class="flex h-full flex-col rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-5 dark:border-gray-800 dark:bg-gray-900"
                >
                    <div class="flex items-center justify-between">
                        <Skeleton class="h-4 w-36" />
                        <Skeleton class="h-9 w-9 shrink-0 rounded-lg" />
                    </div>

                    <Skeleton class="mt-0.5 h-6 w-14" />

                    <Skeleton class="mt-1 h-2.5 w-32" />
                </div>

                <!-- Kartu 3: Pinjaman aktif (nilai + keterangan) -->
                <div
                    class="flex h-full flex-col rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-5 dark:border-gray-800 dark:bg-gray-900"
                >
                    <div class="flex items-center justify-between">
                        <Skeleton class="h-4 w-24" />
                        <Skeleton class="h-9 w-9 shrink-0 rounded-lg" />
                    </div>

                    <Skeleton class="mt-0.5 h-6 w-14" />

                    <Skeleton class="mt-1 h-2.5 w-28" />
                </div>

                <!-- Kartu 4: Total Users (nilai + keterangan) -->
                <div
                    class="flex h-full flex-col rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-5 dark:border-gray-800 dark:bg-gray-900"
                >
                    <div class="flex items-center justify-between">
                        <Skeleton class="h-4 w-24" />
                        <Skeleton class="h-9 w-9 shrink-0 rounded-lg" />
                    </div>

                    <Skeleton class="mt-0.5 h-6 w-16" />

                    <Skeleton class="mt-1 h-2.5 w-40" />
                </div>
            </div>
        </div>

        <!-- Grafik Peminjaman (lebar tetap) + Grafik Feedback (kolom kanan) -->
        <div
            class="grid grid-cols-1 gap-3 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1.25fr)]"
        >
            <GrafikPeminjamanCardSkeleton class="lg:col-span-2" />
            <GrafikFeedbackCardSkeleton />
        </div>

        <!-- Aktivitas Peminjam Terbaru (kiri) + Ajuan Pengembalian & Terlambat (kanan) -->
        <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
            <AktivitasPeminjamanPanelSkeleton />
            <RecentLoanTableSkeleton />
        </div>
    </div>
</template>