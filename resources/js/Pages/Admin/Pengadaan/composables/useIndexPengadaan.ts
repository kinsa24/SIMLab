import { ref, computed, watch, type Ref } from "vue";
import { router } from "@inertiajs/vue3";
import type { Pengadaan, PaginatorMeta } from "@/types/models";
import { useServerPagination } from "@/composables/useServerPagination";
import { formatTanggalWaktu as formatTanggal, tanggalSaja } from "@/utils/date";

export type PengadaanRow = Pengadaan;

export function useIndexPengadaan(
    pengadaans: Ref<Pengadaan[]>,
    meta: Ref<PaginatorMeta>,
    periodeList: Ref<string[]>,
) {
    // --------------------------------------------------------
    // Search & Filter (state diquery string)
    // --------------------------------------------------------

    const query = typeof window !== "undefined"
        ? new URLSearchParams(window.location.search)
        : new URLSearchParams();

    const search = ref(query.get("q") ?? "");
    const dateFrom = ref(query.get("date_from") ?? "");
    const dateTo = ref(query.get("date_to") ?? "");
    const filterPeriode = ref<string>(query.get("periode") ?? "");

    // --------------------------------------------------------
    // Opsi Periode
    // --------------------------------------------------------
    // Periode dikirim server (distinct seluruh pengadaan),
    // sehingga dropdown tetap lengkap walau data dipaginasi.

    const periodeOptions = computed(() =>
        periodeList.value.map((periode) => ({
            id: periode,
            label: periode,
        })),
    );

    // --------------------------------------------------------
    // Pagination server-side
    // --------------------------------------------------------

    const { currentPage, totalPages, total, perPage, goTo: goToPage, apply, loading } = useServerPagination({
        url: stafPath("/admin/pengadaan"),
        meta: () => meta.value,
        params: () => ({
            q: search.value.trim(),
            date_from: dateFrom.value,
            date_to: dateTo.value,
            periode: filterPeriode.value,
        }),
    });

    watch([search, dateFrom, dateTo, filterPeriode], () => apply());

    /** Baris halaman aktif — sudah datang dari server */
    const rows = pengadaans;

    // --------------------------------------------------------
    // Delete Pengadaan
    // --------------------------------------------------------

    const showDeleteDialog = ref(false);

    const rowToDelete =
        ref<PengadaanRow | null>(null);

    const openDeleteDialog = (
        row: PengadaanRow,
    ) => {
        rowToDelete.value = row;
        showDeleteDialog.value = true;
    };

    const confirmDelete = () => {
        if (!rowToDelete.value) {
            return;
        }

        router.delete(
            stafPath(`/admin/pengadaan/${tanggalSaja(rowToDelete.value.tanggal)}/${rowToDelete.value.id}`),
            {
                onFinish: () => {
                    showDeleteDialog.value = false;
                    rowToDelete.value = null;
                },
            },
        );
    };

    return {
        search,
        dateFrom,
        dateTo,
        filterPeriode,

        periodeOptions,
        rows,

        currentPage,
        totalPages,
        total,
        perPage,
        goToPage,
        loading,

        showDeleteDialog,
        rowToDelete,
        openDeleteDialog,
        confirmDelete,

        formatTanggal,
    };
}
