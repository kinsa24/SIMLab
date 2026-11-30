<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";

/**
 * Skeleton halaman Profil staf admin & laboran (`Admin/Profil/Profil.vue`):
 * hero compact, kartu avatar di kolom kiri, lalu kartu Info Pengguna dan
 * Security di kolom kanan. Kartu Security memuat kolom identitas login
 * (Username) sesuai UI terbaru.
 */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" />

        <div class="grid gap-6 lg:grid-cols-3">
            <!-- Kartu kiri: avatar + nama -->
            <div
                class="flex h-max flex-col items-center rounded-lg border border-gray-200 bg-white p-8 text-center shadow-sm dark:border-gray-800 dark:bg-gray-900"
            >
                <div class="relative">
                    <Skeleton class="size-32 rounded-full" />
                    <Skeleton class="absolute bottom-1 right-1 h-9 w-9 rounded-full" />
                </div>

                <Skeleton class="mt-5 h-4 w-40 max-w-full" />
                <Skeleton class="mt-1 h-3 w-28" />
            </div>

            <!-- Kolom kanan: Info Pengguna + Security -->
            <div class="space-y-6 lg:col-span-2">
                <!-- Info Pengguna: tiga baris label + input terkunci (Nama, Username/NIP, Email) -->
                <div
                    class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900"
                >
                    <Skeleton class="h-4 w-36" />

                    <div class="mt-4 space-y-4">
                        <div
                            v-for="baris in 3"
                            :key="baris"
                            class="grid gap-1 sm:grid-cols-[160px_minmax(0,1fr)] sm:items-center sm:gap-4"
                        >
                            <Skeleton class="h-3 w-20" />
                            <Skeleton class="h-10 w-full rounded-lg" />
                        </div>
                    </div>
                </div>

                <!-- Security: kolom username baru + baris ubah password -->
                <div
                    class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900"
                >
                    <Skeleton class="h-4 w-24" />

                    <div class="mt-4 space-y-4">
                        <div class="space-y-2">
                            <Skeleton class="h-3 w-24" />
                            <Skeleton class="h-10 w-full rounded-lg" />
                            <Skeleton class="h-2.5 w-44 max-w-full" />
                        </div>

                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-end">
                            <Skeleton class="h-10 w-40 shrink-0 rounded-lg" />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>