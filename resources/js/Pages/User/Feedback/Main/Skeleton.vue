<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";

/**
 * Skeleton halaman Feedback user (`User/Feedback/Main/index.vue`): hero
 * compact, lalu satu kartu form di tengah (pilih layanan, papan panduan,
 * rating bintang, masukan, dan tombol aksi). Tabel riwayat tidak dirender
 * karena dinonaktifkan di halaman.
 */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" />

        <!-- Kartu form: FormFeedback.vue -->
        <section
            class="min-w-0 space-y-5 sm:mx-auto sm:w-full sm:max-w-xl sm:rounded-xl sm:border sm:border-border sm:bg-card sm:p-6"
        >
            <div class="w-full space-y-5">
                <!-- Layanan -->
                <div class="w-full min-w-0">
                    <Skeleton class="h-2.5 w-32" />
                    <Skeleton class="mt-1.5 h-10 w-full rounded-lg" />
                </div>

                <!-- Kotak pesan panduan -->
                <Skeleton class="h-14 w-full rounded-xl" />

                <!-- Tingkat kepuasan 1–5 -->
                <div class="min-w-0">
                    <Skeleton class="mx-auto h-3 w-48 max-w-full" />
                    <div class="mt-2 flex items-center justify-center gap-2">
                        <Skeleton v-for="opsi in 5" :key="opsi" class="size-8 rounded-full" />
                    </div>
                </div>

                <!-- Masukan & saran -->
                <div>
                    <Skeleton class="h-2.5 w-44 max-w-full" />
                    <Skeleton class="mt-1.5 h-28 w-full rounded-lg" />
                </div>

                <!-- Aksi -->
                <div class="flex flex-col-reverse gap-2 border-t border-border pt-4 sm:flex-row sm:justify-end">
                    <Skeleton class="h-9 w-full rounded-lg sm:w-24" />
                    <Skeleton class="h-9 w-full rounded-lg sm:w-28" />
                </div>
            </div>
        </section>
    </div>
</template>