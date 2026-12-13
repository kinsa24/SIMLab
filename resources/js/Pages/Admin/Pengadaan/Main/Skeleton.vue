<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";

/**
 * Skeleton halaman Data Pengadaan (index).
 *
 * Meniru `Pages/Admin/Pengadaan/Main/index.vue` + `Components/Table/DataTable.vue`:
 * hero compact, baris filter setinggi kontrol asli (h-11), lalu kartu tabel
 * dengan lebar kolom dan padding sel yang sama.
 */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" with-actions />

        <div class="space-y-3">
            <!-- Baris filter (di luar kartu tabel, pola DataTable) -->
            <div class="grid w-full grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center sm:gap-3">
                <Skeleton class="h-11 w-full rounded-lg sm:w-36" />
                <Skeleton class="h-11 w-full rounded-lg sm:w-36" />
            </div>

            <!-- Kartu tabel -->
            <div
                class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900"
            >
                <div class="overflow-x-auto">
                    <table class="w-full table-fixed text-left" style="min-width: 52rem">
                        <thead>
                            <tr class="text-[13px] font-semibold tracking-tight text-slate-800 dark:text-gray-200">
                                <th
                                    class="border-b border-gray-300 px-4 py-3 text-center dark:border-gray-600"
                                    style="width: 64px"
                                >
                                    <Skeleton class="mx-auto h-3 w-6" />
                                </th>
                                <th
                                    class="border-b border-gray-300 px-4 py-3 dark:border-gray-600"
                                    style="width: 22%"
                                >
                                    <Skeleton class="h-3 w-16" />
                                </th>
                                <th
                                    class="border-b border-gray-300 px-4 py-3 dark:border-gray-600"
                                    style="width: 20%"
                                >
                                    <Skeleton class="h-3 w-16" />
                                </th>
                                <th
                                    class="border-b border-gray-300 px-4 py-3 dark:border-gray-600"
                                    style="width: 20%"
                                >
                                    <Skeleton class="h-3 w-14" />
                                </th>
                                <th
                                    class="border-b border-gray-300 px-4 py-3 dark:border-gray-600"
                                    style="width: 14%"
                                >
                                    <Skeleton class="h-3 w-14" />
                                </th>
                                <th
                                    class="border-b border-gray-300 px-4 py-3 text-center dark:border-gray-600"
                                    style="width: 88px"
                                >
                                    <Skeleton class="mx-auto h-2.5 w-8" />
                                </th>
                            </tr>
                        </thead>

                        <!-- Padding & zebra mengikuti tbody DataTable -->
                        <tbody
                            class="[&_td]:border-b [&_td]:border-gray-300 [&_tr:last-child_td]:border-b-0 [&_td]:dark:border-gray-600 [&_td]:px-4 [&_td]:py-3 [&_td]:text-[13px] [&_td]:text-gray-700 [&_td]:dark:text-gray-300 [&_tr:nth-child(odd)]:bg-gray-100/20 dark:[&_tr:nth-child(odd)]:bg-white/[0.025]"
                        >
                            <tr v-for="baris in 10" :key="baris">
                                <td class="!text-center">
                                    <Skeleton class="mx-auto h-3 w-5" />
                                </td>
                                <td>
                                    <Skeleton class="h-3 w-28" />
                                </td>
                                <td>
                                    <Skeleton class="h-3 w-24" />
                                </td>
                                <td>
                                    <Skeleton class="h-3 w-20" />
                                </td>
                                <td>
                                    <Skeleton class="h-5 w-16 rounded-lg" />
                                </td>
                                <td class="!text-center">
                                    <Skeleton class="mx-auto h-7 w-9 rounded-md" />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</template>
