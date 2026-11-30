import { computed, ref, watch, type Ref } from "vue";
import { useServerPagination } from "@/composables/useServerPagination";
import type { PaginatorMeta } from "@/types/models";

export type InventarisReportRow = {
    id: number;
    kode_barang: string | null;
    nup: string | null;
    nama_barang: string;
    merk_tipe: string | null;
    tahun_perolehan: number;
    jumlah: number;
    lokasi: string;
    kondisi: "B" | "RR" | "RB";
    foto_url: string | null;
    keterangan: string | null;
};

export type InventarisReportFilters = {
    q: string;
    tahun: number | "";
    laboratorium: number | "";
};

/**
 * Pencarian, filter tahun/laboratorium, dan pagination server-side
 * untuk halaman Laporan › Inventaris.
 */
export function useInventarisReport(
    rows: Ref<InventarisReportRow[]>,
    meta: Ref<PaginatorMeta>,
    filters: Ref<InventarisReportFilters>,
    tahunOptions: Ref<number[]>,
    indexUrl: string,
) {
    const search = ref(filters.value.q ?? "");
    const tahun = ref<number | string>(filters.value.tahun ?? "");
    const laboratorium = ref<number | string>(filters.value.laboratorium ?? "");

    const tahunOptionsList = computed(() =>
        tahunOptions.value.map((item) => ({ id: item, label: String(item) })),
    );

    const { currentPage, totalPages, total, perPage, goTo, apply, loading } = useServerPagination({
        url: indexUrl,
        meta: () => meta.value,
        params: () => ({
            q: search.value.trim(),
            tahun: tahun.value,
            laboratorium: laboratorium.value,
        }),
    });

    watch([search, tahun, laboratorium], () => apply());

    return {
        search,
        tahun,
        laboratorium,
        tahunOptions: tahunOptionsList,
        rows,
        currentPage,
        totalPages,
        total,
        perPage,
        goToPage: goTo,
        loading,
    };
}