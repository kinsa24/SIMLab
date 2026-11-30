<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";

/**
 * Skeleton halaman Ajukan Peminjaman (`User/AlatBahan/Ajukan/index.vue`):
 * hero, lalu grid dua kolom — daftar barang di kiri, panel form di kanan.
 */
</script>

<template>
    <div class="space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" with-breadcrumb />

        <div class="grid min-w-0 gap-5 lg:grid-cols-[minmax(0,1fr)_360px] lg:items-start">
            <div class="min-w-0 space-y-3">
                <div class="rounded-xl border border-border bg-card">
                    <div class="flex items-center justify-between border-b border-border px-4 py-3">
                        <Skeleton class="h-3.5 w-40" />
                        <Skeleton class="h-3 w-16" />
                    </div>

                    <div class="space-y-2.5 p-4">
                        <div
                            v-for="item in 4"
                            :key="item"
                            class="flex items-center justify-between gap-3 rounded-xl border border-border p-3"
                        >
                            <div class="min-w-0 flex-1">
                                <Skeleton class="h-3 w-3/4" />
                                <Skeleton class="mt-1.5 h-2.5 w-24" />
                                <Skeleton class="mt-2 h-5 w-28 rounded-full" />
                            </div>
                            <Skeleton class="h-9 w-28 rounded-lg" />
                        </div>
                    </div>
                </div>

                <Skeleton class="h-10 w-40 rounded-lg" />
            </div>

            <!-- Kanan: panel form -->
            <div class="space-y-4 rounded-xl border border-border bg-card p-5">
                <Skeleton class="h-11 w-full rounded-lg" />
                <Skeleton class="h-20 w-full rounded-lg" />
                <Skeleton class="h-11 w-full rounded-lg" />
                <Skeleton class="h-11 w-full rounded-lg" />
                <Skeleton class="h-24 w-full rounded-lg" />
                <Skeleton class="h-9 w-full rounded-lg" />
            </div>
        </div>
    </div>
</template>
