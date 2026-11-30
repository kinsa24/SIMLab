<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";

/**
 * Skeleton dashboard pengguna (`User/Dashboard/Dashboard.vue`).
 *
 * Layout 2 kolom: sapaan di kiri (rata tengah vertikal) dan logo hello di kanan
 * (dari md ke atas; di mobile logo tampil lebih dulu di atas sapaan), lalu
 * kartu progres pengajuan berisi timeline langkah.
 */
</script>

<template>
    <div class="space-y-6" aria-hidden="true">
        <section class="grid gap-6 md:grid-cols-[1.1fr_1fr] md:items-center">
            <div class="order-2 flex min-w-0 flex-col justify-center md:order-1 md:pl-4">
                <Skeleton class="h-2.5 w-28" />

                <div class="mt-3 mb-1 flex w-fit items-center gap-1.5 rounded-full py-1 pr-2 pl-3">
                    <Skeleton class="h-5 w-20 rounded-full" />
                </div>

                <Skeleton class="h-7 w-64 max-w-full" />
                <Skeleton class="mt-2 h-3 w-80 max-w-full" />
                <Skeleton class="mt-1.5 h-3 w-64 max-w-full" />

                <div class="mt-4 flex flex-col gap-2 sm:flex-row">
                    <Skeleton class="h-9 w-40 rounded-lg" />
                    <Skeleton class="h-9 w-44 rounded-lg" />
                </div>
            </div>

            <!-- Logo hello (tanpa kartu pembungkus) -->
            <Skeleton
                class="order-1 aspect-[3/2] w-full max-w-sm justify-self-center rounded-2xl md:order-2 md:max-h-[340px] md:max-w-none"
            />
        </section>

        <!-- ProgressPengajuanCard -->
        <div class="overflow-hidden rounded-lg border border-border bg-card">
            <div class="flex items-start gap-3.5 px-5 py-4">
                <Skeleton class="size-9 shrink-0 rounded-lg" />

                <div class="min-w-0 flex-1 space-y-2">
                    <Skeleton class="h-3.5 w-48 max-w-full" />
                    <Skeleton class="h-2.5 w-64 max-w-full" />
                </div>

                <Skeleton class="h-8 w-24 shrink-0 rounded-md" />
            </div>

            <!-- PerjalananStatus -->
            <div class="min-w-0 border-t border-border bg-muted/30 px-5 pt-4 pb-4">
                <ol class="flex w-full min-w-0 items-start">
                    <li v-for="langkah in 4" :key="langkah" class="relative min-w-0 flex-1 text-center">
                        <div class="flex justify-center">
                            <Skeleton class="size-7 rounded-full" />
                        </div>
                        <Skeleton class="mx-auto mt-2.5 h-2.5 w-16 max-w-full" />
                    </li>
                </ol>
            </div>
        </div>
    </div>
</template>
