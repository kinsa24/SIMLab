<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";

/**
 * Skeleton halaman Tambah Pengadaan (`Admin/Pengadaan/CreatePengadaan/index.vue`):
 * hero + tombol Import, kartu informasi (3 input), kartu daftar barang
 * (tabel isian 6 kolom + footer Tambah/Total), lalu baris aksi
 * Kembali / Simpan Draft / Simpan & Selesai.
 */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" with-breadcrumb with-actions />

        <div class="space-y-6">
            <!-- InfoFormCard (mode create): 3 input -->
            <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div v-for="bidang in 3" :key="bidang" class="space-y-2">
                        <Skeleton class="h-2.5 w-24" />
                        <Skeleton class="h-11 w-full rounded-lg" />
                    </div>
                </div>
            </div>

            <!-- ItemsFormCard: tabel isian 6 kolom -->
            <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="mb-4">
                    <Skeleton class="h-3 w-32" />
                </div>

                <div class="overflow-x-auto pb-1">
                    <table class="w-full table-fixed text-left text-xs" style="min-width: 1080px">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-800">
                                <th class="pb-2 pr-6"><Skeleton class="h-2.5 w-20" /></th>
                                <th class="w-[80px] pb-2 pr-3"><Skeleton class="h-2.5 w-10" /></th>
                                <th class="w-[80px] pb-2 pr-3"><Skeleton class="h-2.5 w-12" /></th>
                                <th class="w-[104px] pb-2 pr-2"><Skeleton class="h-2.5 w-12" /></th>
                                <th class="w-[180px] pb-2 pr-3"><Skeleton class="h-2.5 w-20" /></th>
                                <th class="w-16 pb-2" />
                            </tr>
                        </thead>

                        <tbody>
                            <tr v-for="baris in 3" :key="baris" class="border-b border-gray-100 last:border-b-0 dark:border-gray-800/60">
                                <td class="py-3 pr-6 align-middle"><Skeleton class="h-9 w-full rounded-lg" /></td>
                                <td class="py-3 pr-3 align-middle"><Skeleton class="h-6 w-12 rounded" /></td>
                                <td class="py-3 pr-3 align-middle"><Skeleton class="h-3 w-10" /></td>
                                <td class="py-3 pr-2 align-middle"><Skeleton class="h-9 w-full rounded-lg" /></td>
                                <td class="py-3 pr-3 align-middle"><Skeleton class="h-9 w-full rounded-lg" /></td>
                                <td class="w-16 py-3 align-middle text-center"><Skeleton class="mx-auto h-3 w-10" /></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mt-4 flex items-center justify-between gap-4 border-t border-gray-200 pt-4 dark:border-gray-800">
                    <Skeleton class="h-3 w-28" />
                    <Skeleton class="h-3 w-24" />
                </div>
            </div>

            <!-- Baris aksi -->
            <div class="flex items-center justify-between gap-3 sm:gap-6">
                <Skeleton class="h-9 w-24 rounded-lg" />
                <div class="flex items-center gap-2 sm:gap-3">
                    <Skeleton class="h-9 w-28 rounded-lg" />
                    <Skeleton class="h-9 w-32 rounded-lg" />
                </div>
            </div>
        </div>
    </div>
</template>