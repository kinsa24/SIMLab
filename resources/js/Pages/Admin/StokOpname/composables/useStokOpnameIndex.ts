import { ref, watch, type Ref } from "vue";
import type { StokOpnameKegiatan, PaginatorMeta } from "@/types/models";
import { useServerPagination } from "@/composables/useServerPagination";
import { formatTanggalWaktu as formatTanggal } from "@/utils/date";

/**
 * Halaman utama Stok Opname: daftar identitas kegiatan (sumber pengadaan).
 * Tabel opname per laboratorium ada di halaman detail identitas.
 */
export function useStokOpnameIndex(
    kegiatans: Ref<StokOpnameKegiatan[]>,
    meta: Ref<PaginatorMeta>,
) {
    const query = typeof window !== "undefined"
        ? new URLSearchParams(window.location.search)
        : new URLSearchParams();

    const search = ref(query.get("q") ?? "");

    const { currentPage, totalPages, total, perPage, goTo: goToPage, apply, loading } = useServerPagination({
        url: stafPath("/admin/stok-opname"),
        meta: () => meta.value,
        params: () => ({ q: search.value.trim() }),
    });

    watch(search, () => apply());

    /** Baris halaman aktif — sudah datang dari server */
    const rows = kegiatans;

    return {
        search,
        rows,
        currentPage,
        totalPages,
        total,
        perPage,
        goToPage,
        loading,
        formatTanggal,
    };
}
