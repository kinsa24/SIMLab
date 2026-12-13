<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import SkeletonTabs from "@/Components/Skeleton/SkeletonTabs.vue";

/**
 * Skeleton halaman Informasi Publik › Hero & Footer
 * (`Admin/InformasiPublik/Pengaturan/index.vue`).
 *
 * Tiga kartu seksi: Hero berisi daftar foto (thumbnail + tombol urutan),
 * Layanan berisi tiga textarea bertumpuk, dan Footer berisi input/textarea
 * dengan beberapa baris dua kolom, lalu tombol simpan di kanan bawah.
 */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" />

        <SkeletonTabs :tabs="6" />

        <div class="space-y-6">
            <!-- Hero -->
            <section class="space-y-5 rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
                <Skeleton class="h-4 w-16" />

                <div>
                    <div class="flex items-center justify-between gap-3">
                        <Skeleton class="h-2.5 w-24" />
                        <Skeleton class="h-5 w-10 rounded-full" />
                    </div>

                    <div class="mt-2 space-y-1.5">
                        <Skeleton class="h-2.5 w-full max-w-2xl" />
                        <Skeleton class="h-2.5 w-3/4 max-w-xl" />
                    </div>

                    <ul class="mt-3 space-y-3">
                        <li
                            v-for="foto in 3"
                            :key="foto"
                            class="flex items-center gap-3 rounded-xl border border-gray-200 p-3 dark:border-gray-700"
                        >
                            <Skeleton class="h-7 w-7 shrink-0 rounded-full" />
                            <Skeleton class="h-16 w-24 shrink-0 rounded-lg" />

                            <div class="min-w-0 flex-1 space-y-2">
                                <Skeleton class="h-3 w-40 max-w-full" />
                                <Skeleton class="h-2.5 w-20" />
                            </div>

                            <div class="flex shrink-0 items-center gap-1.5">
                                <Skeleton class="h-8 w-8 rounded-lg" />
                                <Skeleton class="h-8 w-8 rounded-lg" />
                                <Skeleton class="h-8 w-16 rounded-lg" />
                            </div>
                        </li>
                    </ul>

                    <div class="mt-4 space-y-2">
                        <Skeleton class="h-10 w-full rounded-lg" />
                        <Skeleton class="h-2.5 w-full max-w-2xl" />
                    </div>
                </div>

                <Skeleton class="h-2.5 w-44" />
            </section>

            <!-- Layanan -->
            <section class="space-y-5 rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
                <Skeleton class="h-4 w-20" />

                <div v-for="bidang in 3" :key="bidang" class="space-y-2">
                    <Skeleton class="h-2.5 w-28" />
                    <Skeleton class="h-16 w-full rounded-lg" />
                </div>

                <Skeleton class="h-2.5 w-44" />
            </section>

            <!-- Footer -->
            <section class="space-y-5 rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
                <Skeleton class="h-4 w-16" />

                <div class="space-y-2">
                    <Skeleton class="h-2.5 w-36" />
                    <Skeleton class="h-11 w-full rounded-lg" />
                </div>

                <div class="space-y-2">
                    <Skeleton class="h-2.5 w-20" />
                    <Skeleton class="h-20 w-full rounded-lg" />
                </div>

                <div class="grid gap-5 md:grid-cols-2">
                    <div v-for="bidang in 2" :key="bidang" class="space-y-2">
                        <Skeleton class="h-2.5 w-20" />
                        <Skeleton class="h-11 w-full rounded-lg" />
                    </div>
                </div>

                <div class="grid gap-5 md:grid-cols-2">
                    <div v-for="bidang in 2" :key="bidang" class="space-y-2">
                        <Skeleton class="h-2.5 w-24" />
                        <Skeleton class="h-11 w-full rounded-lg" />
                    </div>
                </div>

                <div class="space-y-2">
                    <Skeleton class="h-2.5 w-44" />
                    <Skeleton class="h-16 w-full rounded-lg" />
                    <Skeleton class="h-2.5 w-full max-w-xl" />
                </div>

                <div class="grid gap-5 md:grid-cols-2">
                    <div v-for="bidang in 6" :key="bidang" class="space-y-2">
                        <Skeleton class="h-2.5 w-24" />
                        <Skeleton class="h-11 w-full rounded-lg" />
                    </div>
                </div>

                <Skeleton class="h-2.5 w-44" />
            </section>

            <div class="flex justify-end">
                <Skeleton class="h-10 w-24 rounded-lg" />
            </div>
        </div>
    </div>
</template>
