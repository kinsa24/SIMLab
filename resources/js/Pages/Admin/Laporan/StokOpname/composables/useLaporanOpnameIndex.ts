import { ref, watch, type Ref } from "vue";
import { useServerPagination } from "@/composables/useServerPagination";
import type { PaginatorMeta } from "@/types/models";
import type { LaporanOpnameStatus } from "@/utils/stokOpnameStatus";

export type LaporanOpnameReport = {
    sumber: string;
    periode: string;
    jumlah_barang: number;
    pengadaan_terakhir: string | null;
    status: LaporanOpnameStatus;
    finalized_at: string | null;
    show_url: string;
    print_url: string;
    pdf_url: string;
};

/**
 * Pencarian + pagination server-side untuk daftar laporan opname.
 *
 * Pola sama dengan halaman daftar lain (lihat useStokOpnameIndex):
 * query `q` disimpan di URL, halaman dibatasi 16 baris dari server.
 */
export function useLaporanOpnameIndex(
    reports: Ref<LaporanOpnameReport[]>,
    meta: Ref<PaginatorMeta>,
    indexUrl: string,
) {
    const query = typeof window !== "undefined"
        ? new URLSearchParams(window.location.search)
        : new URLSearchParams();

    const search = ref(query.get("q") ?? "");

    const { currentPage, totalPages, total, perPage, goTo, apply, loading } = useServerPagination({
        url: indexUrl,
        meta: () => meta.value,
        params: () => ({ q: search.value.trim() }),
    });

    watch(search, () => apply());

    return {
        search,
        rows: reports,
        currentPage,
        totalPages,
        total,
        perPage,
        goToPage: goTo,
        loading,
    };
}
