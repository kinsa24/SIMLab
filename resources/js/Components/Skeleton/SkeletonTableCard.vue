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
        /** Kelas pembungkus baris filter (mis. nowrap untuk halaman tertentu). */
        filtersClass?: string;
        minWidth?: string;
        /** `false` untuk tabel di dalam kartu yang sudah punya bingkai sendiri. */
        bordered?: boolean;
    }>(),
    {
        rows: 5,
        filters: () => [],
        filtersClass: "flex flex-wrap items-center gap-3",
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
        <div v-if="filters.length > 0" :class="filtersClass">
            <Skeleton v-for="(lebar, index) in filters" :key="index" class="h-11 rounded-lg" :class="lebar" />
        </div>

        <slot name="after-filters" />

        <div
            class="overflow-hidden"
            :class="
                bordered
                    ? 'rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900'
                    : ''
            "
        >
            <!-- Tabel (disembunyikan di bawah md bila halaman memakai kartu mobile) -->
            <div :class="$slots.mobile ? 'hidden md:block' : 'overflow-x-auto'">
                <table class="w-full table-fixed text-left" :style="{ minWidth }">
                    <thead>
                        <tr class="text-[13px] font-semibold tracking-tight text-slate-800 dark:text-gray-200">
                            <th
                                v-for="(kolom, index) in columns"
                                :key="index"
                                class="border-b border-gray-300 px-4 py-4 dark:border-gray-600"
                                :class="{
                                    'text-center': kolom.align === 'center',
                                    'text-right': kolom.align === 'right',
                                }"
                                :style="kolom.width ? { width: kolom.width } : undefined"
                            >
                                <Skeleton
                                    class="h-3"
                                    :class="kolom.align === 'center' ? 'mx-auto w-8' : 'w-12'"
                                />
                            </th>
                        </tr>
                    </thead>

                    <tbody
                        class="[&_td]:border-b [&_td]:border-gray-300 [&_tr:last-child_td]:border-b-0 [&_td]:dark:border-gray-600 [&_td]:px-4 [&_td]:py-3 [&_td]:text-[13px] [&_td]:text-gray-700 [&_td]:dark:text-gray-300 [&_tr:nth-child(odd)]:bg-gray-100/20 dark:[&_tr:nth-child(odd)]:bg-white/[0.025]"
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

            <!-- Kartu mobile, sama seperti DataTable saat halaman mengisi slot #mobile -->
            <div v-if="$slots.mobile" class="md:hidden">
                <div class="divide-y divide-gray-100 dark:divide-gray-800">
                    <slot name="mobile">
                        <div
                            v-for="baris in rows"
                            :key="baris"
                            class="flex items-start gap-3 px-4 py-3.5 sm:px-6"
                        >
                            <Skeleton class="size-10 shrink-0 rounded-lg" />
                            <div class="flex-1 space-y-2">
                                <Skeleton class="h-3 w-2/3" />
                                <Skeleton class="h-3 w-1/2" />
                            </div>
                        </div>
                    </slot>
                </div>
            </div>

            <div v-if="$slots['footer-note']" class="border-t border-gray-200 px-6 py-3 dark:border-gray-800">
                <slot name="footer-note" />
            </div>
        </div>
    </div>
</template>
