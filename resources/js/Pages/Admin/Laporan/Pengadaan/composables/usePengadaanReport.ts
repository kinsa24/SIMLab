import { computed, ref, watch, type Ref } from "vue";
import { useServerPagination } from "@/composables/useServerPagination";
import type { PaginatorMeta } from "@/types/models";

export type PengadaanReportRow = {
    id: number;
    tanggal: string;
    sumber: string;
    periode: string;
    jumlah_item: number;
    jumlah_kuantitas: number | null;
    detail_url: string;
    pdf_url: string;
    print_url: string;
};

/**
 * Pencarian, filter tanggal/periode, dan pagination server-side
 * untuk halaman Laporan Pengadaan.
 */
export function usePengadaanReport(
    rows: Ref<PengadaanReportRow[]>,
    meta: Ref<PaginatorMeta>,
    periods: Ref<string[]>,
    indexUrl: string,
) {
    const query = typeof window !== "undefined"
        ? new URLSearchParams(window.location.search)
        : new URLSearchParams();

    const search = ref(query.get("q") ?? "");
    const tanggal = ref(query.get("tanggal") ?? "");
    const periode = ref(query.get("periode") ?? "");

    const periodeOptions = computed(() =>
        periods.value.map((item) => ({ id: item, label: item })),
    );

    const { currentPage, totalPages, total, perPage, goTo, apply, loading } = useServerPagination({
        url: indexUrl,
        meta: () => meta.value,
        params: () => ({
            q: search.value.trim(),
            tanggal: tanggal.value,
            periode: periode.value,
        }),
    });

    watch([search, tanggal, periode], () => apply());

    return {
        search,
        tanggal,
        periode,
        periodeOptions,
        rows,
        currentPage,
        totalPages,
        total,
        perPage,
        goToPage: goTo,
        loading,
    };
}
