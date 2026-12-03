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
            class="mx-auto w-full max-w-xl min-w-0 space-y-5 rounded-xl border border-border bg-card p-4 sm:p-6"
        >
            <div class="w-full space-y-5">
                <!-- Layanan -->
                <div class="w-full min-w-0">
                    <Skeleton class="h-2.5 w-32" />
                    <Skeleton class="mt-1.5 h-10 w-full rounded-lg" />
                </div>

                <!-- Daftar pertanyaan: tiap pertanyaan punya 5 pilihan bulatan -->
                <div class="space-y-4">
                    <div v-for="pertanyaan in 2" :key="pertanyaan" class="space-y-2">
                        <Skeleton class="h-2.5 w-48 max-w-full" />
                        <div v-for="opsi in 5" :key="opsi" class="flex items-center gap-2.5">
                            <Skeleton class="size-4 shrink-0 rounded-full" />
                            <Skeleton class="h-2.5 w-28 max-w-full" />
                        </div>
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