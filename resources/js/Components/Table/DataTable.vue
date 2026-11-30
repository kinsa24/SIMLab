<script setup lang="ts">
import { computed, ref, watch } from "vue";
import Pagination from "@/Components/Pagination/Pagination.vue";
import SearchEmptyState from "@/Components/Card/SearchEmptyState.vue";
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import SkeletonTable from "@/Components/Skeleton/SkeletonTable.vue";
import ScrollHintBar from "./ScrollHintBar.vue";
import { useHorizontalScroll } from "@/composables/useHorizontalScroll";

type Column = string | { label: string; align?: "left" | "center" | "right"; width?: string; class?: string };

const props = withDefaults(
    defineProps<{
        columns: Column[];
        total: number;
        currentPage: number;
        totalPages: number;
        perPage: number;
        emptyText?: string;
        /** Pesan saat tidak ada hasil pencarian/filter. */
        filteredEmptyText?: string;
        /** Tampilkan empty state pencarian (ikon kaca pembesar + pesan). */
        isFiltered?: boolean;
        /** Matikan overflow-x pada pembungkus tabel (mis. supaya dropdown di dalam sel tidak terpotong). */
        noOverflowX?: boolean;
        /** Pakai layout tabel tetap (table-fixed): lebar kolom mengikuti `width` deklaratif, bukan konten.
         *  Default aktif supaya kolom tidak bergeser saat konten berubah (mis. status panjang/pendek).
         *  Teks panjang wrap (turun baris) mengikuti lebar kolomnya sendiri. */
        fixedLayout?: boolean;
        /** Lebar minimum tabel (saat fixedLayout) — turunkan untuk tabel di kolom sempit. */
        minWidth?: string;
        /** Tampilkan skeleton baris selama data sedang dimuat (filter/pagination). */
        loading?: boolean;
        /** Jumlah baris skeleton saat `loading` aktif. */
        skeletonRows?: number;
    }>(),
    {
        emptyText: "Belum ada data.",
        filteredEmptyText: undefined,
        isFiltered: false,
        noOverflowX: false,
        fixedLayout: true,
        minWidth: "52rem",
        loading: false,
        skeletonRows: 5,
    },
);

const emit = defineEmits<{
    (e: "update:currentPage", page: number): void;
}>();

const colLabel = (col: Column): string => (typeof col === "string" ? col : col.label);

const colAlign = (col: Column): "left" | "center" | "right" => (typeof col === "string" ? "left" : (col.align ?? "left"));

const colWidth = (col: Column): string | undefined => (typeof col === "string" ? undefined : col.width);

const colClass = (col: Column): string | undefined => (typeof col === "string" ? undefined : col.class);

const offset = computed(() => (props.currentPage - 1) * props.perPage);

const emptyMessage = computed(() =>
    props.isFiltered ? (props.filteredEmptyText ?? props.emptyText) : props.emptyText,
);

/* ── Indikator scroll horizontal (mobile) ──
   Garis tipis di bawah tabel: track + thumb yang mengikuti posisi geser.
   Hanya muncul kalau tabel memang lebih lebar dari layar. */
const scrollEl = ref<HTMLElement | null>(null);
const { canScroll, thumbWidth, thumbLeft, updateScroll, refresh } = useHorizontalScroll(
    scrollEl,
    () => !props.noOverflowX,
);

watch(
    () => [props.total, props.loading, props.columns.length, props.minWidth, props.fixedLayout, props.noOverflowX],
    () => refresh(),
);
</script>

<template>
    <div class="space-y-3">
        <!-- Filter (di luar kartu tabel — pola seragam semua halaman) -->
        <div v-if="$slots.filters" class="flex flex-wrap items-center gap-3">
            <slot name="filters" />
        </div>

        <slot name="after-filters" />

        <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div v-if="$slots.title" class="border-b border-gray-200 px-4 py-3 dark:border-gray-800">
                <slot name="title" />
            </div>

        <!-- Table (disembunyikan di bawah md kalau halaman menyediakan slot #mobile) -->
        <div
            ref="scrollEl"
            :class="[$slots.mobile ? 'hidden md:block' : '', noOverflowX ? '' : 'overflow-x-auto']"
            @scroll.passive="updateScroll"
        >
            <table
                class="w-full text-left"
                :class="fixedLayout ? 'table-fixed' : ''"
                :style="fixedLayout ? { minWidth } : undefined"
            >
                <thead>
                 <tr class="text-[13px] font-semibold tracking-tight text-slate-800 [&_th]:font-semibold dark:text-gray-200">
                        <th
                            v-for="col in columns"
                            :key="colLabel(col)"
                            class="border-b border-gray-300 px-4 py-3 dark:border-gray-600"
                            :style="colWidth(col) ? { width: colWidth(col) } : undefined"
                            :class="[
                                colClass(col),
                                {
                                    'text-center': colAlign(col) === 'center',
                                    'text-right': colAlign(col) === 'right',
                                },
                            ]"
                        >
                            {{ colLabel(col) }}
                        </th>
                    </tr>
                </thead>

                <!-- Main Body: garis antar baris tegas (2px, lebih gelap dari stripe) + zebra + hover per baris -->
                <tbody
                    class="[&_td]:border-b [&_td]:border-gray-300 [&_tr:last-child_td]:border-b-0 [&_td]:dark:border-gray-600 [&_td]:px-4 [&_td]:py-2 [&_td]:text-[13px] [&_td]:text-gray-700 [&_td]:dark:text-gray-300 [&_tr:nth-child(odd)]:bg-gray-100/20 [&_tr:nth-child(odd):hover]:bg-gray-100/40 [&_tr:nth-child(even):hover]:bg-gray-100/40 dark:[&_tr:nth-child(odd)]:bg-white/[0.025] dark:[&_tr:nth-child(odd):hover]:bg-white/[0.05] dark:[&_tr:nth-child(even):hover]:bg-white/[0.05] [&_tr]:transition-colors [&_tr]:duration-150"
                >
                    <SkeletonTable v-if="loading" :columns="columns" :rows="skeletonRows" />
                    <slot v-else name="body" :offset="offset" />
                </tbody>

                <tbody v-if="!loading && total === 0">
                    <tr>
                        <td :colspan="columns.length" class="px-6 py-10 text-center text-xs text-gray-400">
                            <SearchEmptyState v-if="isFiltered" :message="emptyMessage" />
                            <template v-else>{{ emptyText }}</template>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Indikator scroll horizontal (khusus tampilan kecil): garis tipis, tanpa teks -->
        <ScrollHintBar
            :visible="!loading && canScroll && total > 0 && !noOverflowX"
            :thumb-width="thumbWidth"
            :thumb-left="thumbLeft"
        />

        <!-- Mobile cards (hanya muncul jika slot #mobile diisi) -->
        <div v-if="$slots.mobile" class="md:hidden">
            <div class="divide-y divide-gray-100 dark:divide-gray-800">
                <template v-if="loading">
                    <div
                        v-for="row in skeletonRows"
                        :key="row"
                        class="flex items-start gap-3 px-4 py-3.5 sm:px-6"
                        aria-hidden="true"
                    >
                        <Skeleton class="size-10 shrink-0 rounded-lg" />
                        <div class="flex-1 space-y-2">
                            <Skeleton class="h-3 w-2/3" />
                            <Skeleton class="h-3 w-1/2" />
                        </div>
                    </div>
                </template>
                <slot v-else name="mobile" :offset="offset" />
            </div>
            <div v-if="!loading && total === 0" class="px-6 py-10">
                <SearchEmptyState v-if="isFiltered" :message="emptyMessage" />
                <p v-else class="text-center text-xs text-gray-400">{{ emptyText }}</p>
            </div>
        </div>

        <!-- Optional note below the table (e.g. validation hints) -->
        <div v-if="$slots['footer-note']" class="border-t border-gray-200 px-6 py-3 dark:border-gray-800">
            <slot name="footer-note" />
        </div>

        <!-- Footer Pagination (hanya saat total > 1 halaman) -->
        <div v-if="totalPages > 1" class="border-t border-gray-200 px-6 py-4 dark:border-gray-800">
            <Pagination
                :current-page="currentPage"
                :total-pages="totalPages"
                :total="total"
                :per-page="perPage"
                @update:current-page="emit('update:currentPage', $event)"
            />
        </div>
        </div>
    </div>
</template>
