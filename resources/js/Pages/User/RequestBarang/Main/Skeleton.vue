<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";

/**
 * Skeleton halaman Usulan Barang (`User/RequestBarang/Main/index.vue`):
 * hero compact, kotak informasi statis (InfoBox), kartu form (dua kolom di lg:
 * kiri data input — nama, spesifikasi, jenis/jumlah, kebutuhan — dan kanan
 * keterangan + foto), lalu kartu riwayat usulan. Judul form tidak dirender
 * (dikomentari di FormRequest) dan field Mata Kuliah hanya muncul untuk
 * kebutuhan praktikum.
 */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" />

        <!-- Kotak informasi statis: InfoBox.vue -->
        <div class="rounded-md border-l-4 border-[#13095f] bg-[#eae8e8] px-4 py-3">
            <Skeleton class="h-2.5 w-20" />
            <Skeleton class="mt-2 h-2.5 w-full max-w-3xl" />
            <Skeleton class="mt-1.5 h-2.5 w-3/4 max-w-2xl" />
        </div>

        <!-- Kartu form: FormRequest.vue -->
        <section class="min-w-0 space-y-4 rounded-xl border border-border bg-card p-4 sm:p-5">
            <div class="space-y-4">
                <div class="grid grid-cols-1 gap-x-6 gap-y-4 lg:grid-cols-2">
                    <!-- KIRI: data input -->
                    <div class="min-w-0 space-y-4">
                        <!-- Nama barang -->
                        <div class="space-y-2">
                            <Skeleton class="h-2.5 w-24" />
                            <Skeleton class="h-11 w-full rounded-lg" />
                        </div>

                        <!-- Spesifikasi (textarea) -->
                        <div class="space-y-2">
                            <Skeleton class="h-2.5 w-20" />
                            <Skeleton class="h-16 w-full rounded-lg" />
                        </div>

                        <!-- Jenis | Jumlah -->
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div v-for="bidang in 2" :key="bidang" class="space-y-2">
                                <Skeleton class="h-2.5 w-16" />
                                <Skeleton class="h-11 w-full rounded-lg" />
                            </div>
                        </div>

                        <!-- Kebutuhan (Mata Kuliah hanya untuk praktikum) -->
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="space-y-2">
                                <Skeleton class="h-2.5 w-20" />
                                <Skeleton class="h-11 w-full rounded-lg" />
                            </div>
                        </div>
                    </div>

                    <!-- KANAN: keterangan + foto -->
                    <div class="min-w-0 space-y-4">
                        <!-- Keterangan (textarea) -->
                        <div class="space-y-2">
                            <Skeleton class="h-2.5 w-20" />
                            <Skeleton class="h-28 w-full rounded-lg" />
                        </div>

                        <!-- Foto barang -->
                        <div class="space-y-2">
                            <Skeleton class="h-2.5 w-24" />
                            <Skeleton class="h-20 w-full rounded-lg" />
                        </div>
                    </div>
                </div>

                <!-- Aksi -->
                <div class="flex flex-col-reverse gap-2 border-t border-border pt-4 sm:flex-row sm:justify-end">
                    <Skeleton class="h-9 w-full rounded-lg sm:w-24" />
                    <Skeleton class="h-9 w-full rounded-lg sm:w-32" />
                </div>
            </div>
        </section>

        <!-- Kartu riwayat: RiwayatTable.vue -->
        <section class="min-w-0 overflow-hidden rounded-xl border border-border bg-card">
            <div class="flex items-center gap-2.5 border-b border-border px-4 py-3.5 sm:px-5">
                <Skeleton class="size-4 shrink-0 rounded" />
                <Skeleton class="h-3.5 w-44" />
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-border text-[13px] font-semibold text-foreground">
                            <th class="px-4 py-3 sm:px-5"><Skeleton class="h-2.5 w-16" /></th>
                            <th class="w-24 px-4 py-3 text-right sm:px-5">
                                <Skeleton class="ml-auto h-2.5 w-12" />
                            </th>
                            <th class="w-32 px-4 py-3 sm:px-5"><Skeleton class="h-2.5 w-12" /></th>
                            <th class="px-4 py-3 sm:px-5"><Skeleton class="h-2.5 w-24" /></th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-border text-muted-foreground">
                        <tr v-for="baris in 3" :key="baris" class="align-top">
                            <td class="px-4 py-3 sm:px-5">
                                <Skeleton class="h-3 w-40 max-w-full" />
                                <Skeleton class="mt-1.5 h-2.5 w-28" />
                            </td>
                            <td class="px-4 py-3 sm:px-5">
                                <Skeleton class="ml-auto h-3 w-6" />
                            </td>
                            <td class="px-4 py-3 sm:px-5">
                                <Skeleton class="h-5 w-20 rounded-full" />
                            </td>
                            <td class="px-4 py-3 sm:px-5">
                                <Skeleton class="h-3 w-3/4" />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>