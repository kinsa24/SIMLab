<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import { useDelayedVisible } from "@/composables/useSkeletonDelay";

/**
 * Placeholder kartu "Grafik Feedback" saat prop `grafikFeedback` masih dimuat
 * (Inertia deferred props). Tinggi `h-80` disamakan dengan kartu asli agar
 * grid tidak bergeser saat data datang.
 *
 * Shimmer baru terlihat setelah jeda singkat supaya request cepat tidak berkedip;
 * selama jeda, kotak tetap memakan ruang yang sama (`invisible`).
 */
const tampil = useDelayedVisible();
</script>

<template>
    <div
        class="relative flex h-80 flex-col rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-5 dark:border-gray-800 dark:bg-gray-900"
        :class="{ invisible: !tampil }"
        role="status"
        aria-label="Memuat grafik feedback"
    >
        <div class="shrink-0 space-y-2">
            <Skeleton class="h-3.5 w-32" />
            <Skeleton class="h-3 w-40" />
        </div>

        <div class="mt-2 flex shrink-0 items-center gap-2">
            <Skeleton class="h-8 flex-1 rounded-lg" />
            <Skeleton class="h-8 flex-1 rounded-lg" />
        </div>

        <div class="mt-2 flex min-h-0 flex-1 items-stretch gap-2" aria-hidden="true">
            <div class="w-28 shrink-0 self-center space-y-1">
                <div v-for="i in 5" :key="i" class="flex items-center gap-1.5">
                    <Skeleton class="h-2.5 w-2.5 shrink-0 rounded-full" />
                    <Skeleton class="h-2.5 flex-1" />
                    <Skeleton class="h-2.5 w-5 shrink-0" />
                </div>
            </div>

            <div class="flex min-h-0 min-w-0 flex-1 items-center justify-center">
                <Skeleton class="aspect-square h-full max-h-40 max-w-full rounded-full" />
            </div>
        </div>
    </div>
</template>
