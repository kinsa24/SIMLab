import { computed, ref, watch, type Ref } from "vue";
import { router } from "@inertiajs/vue3";
import type { Peminjaman, PaginatorMeta } from "@/types/models";
import { usePagination } from "@/composables/usePagination";
import { useServerPagination } from "@/composables/useServerPagination";

// RIWAYAT PEMINJAMAN (admin): daftar selesai, ditolak, dan dibatalkan,
// search, pagination, modal detail, hapus riwayat

export function usePeminjamanRiwayat(riwayats: Ref<Peminjaman[]>, meta: Ref<PaginatorMeta>) {
    // --------------------------------------------------------
    // Search & Pagination (state diquery string)
    // --------------------------------------------------------

    const query = typeof window !== "undefined"
        ? new URLSearchParams(window.location.search)
        : new URLSearchParams();

    const search = ref(query.get("q") ?? "");

    const { currentPage, totalPages, total, perPage, goTo: goToPage, apply, loading } = useServerPagination({
        url: stafPath("/admin/peminjaman/riwayat"),
        meta: () => meta.value,
        params: () => ({ q: search.value.trim() }),
    });

    watch(search, () => apply());

    /** Baris halaman aktif — sudah datang dari server */
    const rows = riwayats;

    // --------------------------------------------------------
    // Modal detail (read-only)
    // --------------------------------------------------------

    // Disimpan sebagai id saja; baris segar selalu di-lookup dari `rows`
    // sehingga isi modal ikut kondisi terkini saat props reload.
    const selectedRowId = ref<number | null>(null);
    const selectedRow = computed(
        () => rows.value.find((r) => r.id === selectedRowId.value) ?? null,
    );
    const showDetail = ref(false);

    function openDetail(row: Peminjaman) {
        selectedRowId.value = row.id;
        showDetail.value = true;
    }

    function closeDetail() {
        showDetail.value = false;
        selectedRowId.value = null;
    }

    // --------------------------------------------------------
    // Hapus riwayat
    // --------------------------------------------------------

    const showDeleteDialog = ref(false);
    const rowToDeleteId = ref<number | null>(null);
    const rowToDelete = computed(
        () => rows.value.find((r) => r.id === rowToDeleteId.value) ?? null,
    );
    const deleting = ref(false);

    function openDeleteDialog(row: Peminjaman) {
        rowToDeleteId.value = row.id;
        showDeleteDialog.value = true;
    }

    function confirmDelete() {
        if (!rowToDelete.value) return;
        deleting.value = true;

        router.delete(stafPath(`/admin/peminjaman/riwayat/${rowToDelete.value.id}`), {
            onFinish: () => {
                deleting.value = false;
                showDeleteDialog.value = false;
                rowToDeleteId.value = null;
            },
        });
    }

    // --------------------------------------------------------
    // Pagination tabel barang di modal detail
    // --------------------------------------------------------

    const modalItems = computed(() => selectedRow.value?.details ?? []);

    const {
        paginatedItems: modalPaginatedItems,
        currentPage: modalCurrentPage,
        totalPages: modalTotalPages,
        perPage: modalPerPage,
        goToPage: modalGoToPage,
    } = usePagination(modalItems, 5);

    return {
        search,
        rows,
        currentPage,
        totalPages,
        total,
        perPage,
        goToPage,
        loading,
        selectedRow,
        showDetail,
        openDetail,
        closeDetail,
        showDeleteDialog,
        rowToDelete,
        deleting,
        openDeleteDialog,
        confirmDelete,

        modalItems,
        modalPaginatedItems,
        modalCurrentPage,
        modalTotalPages,
        modalPerPage,
        modalGoToPage,
    };
}
