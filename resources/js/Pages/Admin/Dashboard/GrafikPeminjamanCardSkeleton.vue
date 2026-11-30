<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import { useDelayedVisible } from "@/composables/useSkeletonDelay";

/**
 * Placeholder kartu "Grafik Peminjaman" saat prop `grafik` masih dimuat
 * (Inertia deferred props). Tinggi `h-80` disamakan dengan kartu asli agar
 * grid tidak bergeser saat data datang.
 *
 * Shimmer baru terlihat setelah jeda singkat supaya request cepat tidak berkedip;
 * selama jeda, kotak tetap memakan ruang yang sama (`invisible`).
 */
const tampil = useDelayedVisible();
const tinggiBatang = [38, 62, 46, 78, 54, 88, 44, 70] as const;
</script>

<template>
    <div
        class="relative flex h-80 flex-col rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-5 dark:border-gray-800 dark:bg-gray-900"
        :class="{ invisible: !tampil }"
        role="status"
        aria-label="Memuat grafik peminjaman"
    >
        <div class="flex shrink-0 items-start justify-between gap-3">
            <div class="min-w-0 space-y-2">
                <Skeleton class="h-3.5 w-44" />
                <Skeleton class="h-3 w-28" />
            </div>
            <Skeleton class="h-7 w-20 rounded-lg" />
        </div>

        <div class="mt-4 flex min-h-0 flex-1 items-end gap-2" aria-hidden="true">
            <Skeleton
                v-for="(tinggi, i) in tinggiBatang"
                :key="i"
                class="w-full rounded-t-md"
                :style="{ height: `${tinggi}%` }"
            />
        </div>
    </div>
</template>
