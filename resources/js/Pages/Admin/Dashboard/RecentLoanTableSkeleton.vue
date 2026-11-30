<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import { useDelayedVisible } from "@/composables/useSkeletonDelay";

/**
 * Placeholder panel "Aktifitas Ajuan Pengembalian dan Terlambat" saat prop
 * `loans` masih dimuat (Inertia deferred props).
 *
 * Bentuknya mengikuti gaya list panel "Aktivitas Peminjam Terbaru": judul +
 * subjudul, lalu baris avatar/nama/kanan.
 *
 * Shimmer baru terlihat setelah jeda singkat supaya request cepat tidak berkedip;
 * selama jeda, kotak tetap memakan ruang yang sama (`invisible`).
 */
const tampil = useDelayedVisible();
</script>

<template>
    <div
        class="flex flex-col rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900"
        :class="{ invisible: !tampil }"
        role="status"
        aria-label="Memuat aktivitas ajuan pengembalian"
    >
        <div class="flex shrink-0 items-start justify-between gap-2">
            <div class="min-w-0 space-y-2">
                <Skeleton class="h-3.5 w-64 max-w-full" />
                <Skeleton class="h-3 w-24" />
            </div>
            <Skeleton class="h-3 w-20 shrink-0" />
        </div>

        <div class="mt-3 min-h-0 flex-1 space-y-3" aria-hidden="true">
            <div
                v-for="i in 5"
                :key="i"
                class="flex items-center gap-2.5 border-b border-border pb-2 last:border-0"
            >
                <Skeleton class="h-8 w-8 shrink-0 rounded-full" />

                <div class="min-w-0 flex-1 space-y-1.5">
                    <Skeleton class="h-3 w-2/3" />
                    <Skeleton class="h-3 w-1/2" />
                </div>

                <Skeleton class="h-3 w-24 shrink-0" />
            </div>
        </div>
    </div>
</template>
