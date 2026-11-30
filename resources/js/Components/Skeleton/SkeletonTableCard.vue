<script setup lang="ts">
import Skeleton from "./Skeleton.vue";

interface SkeletonTableColumn {
    width?: string;
    align?: "left" | "center" | "right";
    /** Kelas utuh untuk bar di dalam sel (mis. "mx-auto h-7 w-9 rounded-md"). */
    bar?: string;
}

/**
 * Replika kartu `Components/Table/DataTable.vue` dalam keadaan memuat.
 *
 * Kelas `<thead>`, padding/zebra `<tbody>`, dan pembungkus kartu disalin dari
 * DataTable supaya tinggi baris dan lebar kolom tidak berubah saat data asli
 * muncul. Pagination sengaja tidak dirender karena jumlah halaman belum
 * diketahui pada saat skeleton tampil.
 */
const props = withDefaults(
    defineProps<{
        columns: SkeletonTableColumn[];
        rows?: number;
        /** Kelas lebar tiap kontrol filter; kosong = tanpa baris filter. */
        filters?: string[];
        minWidth?: string;
        /** `false` untuk tabel di dalam kartu yang sudah punya bingkai sendiri. */
        bordered?: boolean;
    }>(),
    {
        rows: 5,
        filters: () => [],
        minWidth: "52rem",
        bordered: true,
    },
);

const barClass = (kolom: SkeletonTableColumn, index: number): string => {
    if (kolom.bar) {
        return kolom.bar;
    }

    const lebar = index === 0 ? "w-1/2" : index === props.columns.length - 1 ? "w-2/3" : "w-3/4";

    return `h-3 ${lebar}${kolom.align === "center" ? " mx-auto" : ""}`;
};
</script>

<template>
    <div class="space-y-3" aria-hidden="true">
        <!-- Filter (di luar kartu tabel — pola DataTable) -->
        <div v-if="filters.length > 0" class="flex flex-wrap items-center gap-3">
            <Skeleton v-for="(lebar, index) in filters" :key="index" class="h-11 rounded-lg" :class="lebar" />
        </div>

        <div
            class="overflow-hidden"
            :class="
                bordered
                    ? 'rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900'
                    : ''
            "
        >
            <div class="overflow-x-auto">
                <table class="w-full table-fixed text-left" :style="{ minWidth }">
                    <thead>
                        <tr class="text-sm font-semibold text-gray-600 dark:text-gray-300">
                            <th
                                v-for="(kolom, index) in columns"
                                :key="index"
                                class="border-b border-gray-300 px-4 py-3 dark:border-gray-600"
                                :class="{
                                    'text-center': kolom.align === 'center',
                                    'text-right': kolom.align === 'right',
                                }"
                                :style="kolom.width ? { width: kolom.width } : undefined"
                            >
                                <Skeleton
                                    class="h-2.5"
                                    :class="kolom.align === 'center' ? 'mx-auto w-8' : 'w-12'"
                                />
                            </th>
                        </tr>
                    </thead>

                    <tbody
                        class="[&_td]:border-b [&_td]:border-gray-300 [&_tr:last-child_td]:border-b-0 [&_td]:dark:border-gray-600 [&_td]:px-4 [&_td]:py-2 [&_td]:text-xs [&_td]:text-gray-600 [&_td]:dark:text-gray-400 [&_tr:nth-child(odd)]:bg-gray-100/20 dark:[&_tr:nth-child(odd)]:bg-white/[0.025]"
                    >
                        <tr v-for="baris in rows" :key="baris">
                            <td
                                v-for="(kolom, index) in columns"
                                :key="index"
                                :style="kolom.width ? { width: kolom.width } : undefined"
                            >
                                <Skeleton class="h-3" :class="barClass(kolom, index)" />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
