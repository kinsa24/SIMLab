import { ref, watch, type Ref } from "vue";
import type { Peminjaman, PaginatorMeta } from "@/types/models";
import { peminjamanStatusLabels, statusColors } from "@/composables/usePeminjaman";
import { useServerPagination } from "@/composables/useServerPagination";
import { formatTanggal } from "@/utils/date";

export type PengembalianRow = Peminjaman;

export function formatPengembalianTanggal(row: Pick<Peminjaman, "tanggal_pinjam" | "tanggal_rencana_kembali">): string {
    return `${formatTanggal(row.tanggal_pinjam)} – ${formatTanggal(row.tanggal_rencana_kembali)}`;
}

export function labelStatusPengembalian(
    row: Pick<Peminjaman, "status"> & { terlambat_hari: number },
): string[] {
    const labels: string[] = [];

    if (row.status === "menunggu_pengembalian") {
        labels.push(peminjamanStatusLabels[row.status]);
    }

    if (row.terlambat_hari > 0) {
        labels.push(`${peminjamanStatusLabels.terlambat} ${row.terlambat_hari} hari`);
    }

    return labels;
}

// MAIN / DAFTAR PENGEMBALIAN

export function usePengembalianIndex(pengembalians: Ref<Peminjaman[]>, meta: Ref<PaginatorMeta>) {
    const query = typeof window !== "undefined"
        ? new URLSearchParams(window.location.search)
        : new URLSearchParams();

    const search = ref(query.get("q") ?? "");

    const { currentPage, totalPages, total, perPage, goTo: goToPage, apply, loading } = useServerPagination({
        url: stafPath("/admin/pengembalian"),
        meta: () => meta.value,
        params: () => ({ q: search.value.trim() }),
    });

    watch(search, () => apply());

    /** Baris halaman aktif — sudah datang dari server */
    const rows = pengembalians;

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
        peminjamanStatusLabels,
        statusColors,
    };
}
