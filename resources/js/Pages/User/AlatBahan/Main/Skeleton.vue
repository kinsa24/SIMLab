<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";

/**
 * Skeleton halaman Alat & Bahan (`User/AlatBahan/Main/index.vue`): hero
 * compact, baris filter (pencarian + tombol FilterPanel), toolbar jumlah
 * tampil (teks saja), grid kartu barang (gambar 4:3), lalu pagination.
 * Jarak filter–hasil memakai `space-y-1.5` seperti halaman asli.
 */
</script>

<template>
    <div class="space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" with-actions />

        <div class="space-y-1.5">
            <!-- Filter: SearchBar + FilterPanel -->
            <div class="flex flex-wrap items-center gap-3">
                <Skeleton class="h-11 w-full rounded-lg sm:flex-1" />
                <Skeleton class="ml-auto h-11 w-28 rounded-lg" />
            </div>

            <!-- ViewToolbar: hanya teks jumlah tampil -->
            <Skeleton class="h-3 w-40" />

            <!-- ItemsGrid -->
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <article
                    v-for="kartu in 6"
                    :key="kartu"
                    class="flex h-full min-w-0 flex-col overflow-hidden rounded-lg border border-border bg-card"
                >
                    <Skeleton class="aspect-[4/3] w-full rounded-none" />

                    <div class="flex min-w-0 flex-1 flex-col px-4 py-3">
                        <Skeleton class="h-2.5 w-20" />
                        <Skeleton class="mt-1.5 h-3.5 w-3/4" />
                        <Skeleton class="mt-1.5 h-2.5 w-28" />

                        <div class="mt-auto flex items-center gap-2 pt-3">
                            <Skeleton class="h-8 w-16 rounded-md" />
                            <Skeleton class="h-8 w-24 rounded-md" />
                        </div>
                    </div>
                </article>
            </div>

            <!-- Pagination -->
            <div class="flex flex-col items-center gap-3 sm:flex-row sm:flex-wrap sm:items-center sm:!justify-center sm:!gap-0">
                <Skeleton class="h-3 w-36" />
                <div class="flex items-center gap-0">
                    <Skeleton class="h-9 w-16 rounded-l-lg" />
                    <Skeleton v-for="tombol in 3" :key="tombol" class="size-9" />
                    <Skeleton class="h-9 w-16 rounded-r-lg" />
                </div>
            </div>
        </div>
    </div>
</template>