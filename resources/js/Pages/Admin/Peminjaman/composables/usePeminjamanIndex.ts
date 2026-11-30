import { computed, ref, watch, type Ref } from "vue";
import { useForm, router } from "@inertiajs/vue3";
import type { Peminjaman, PaginatorMeta } from "@/types/models";
import { useServerPagination } from "@/composables/useServerPagination";
import { peminjamanStatusLabels } from "@/composables/usePeminjaman";
import { formatTanggal } from "@/utils/date";
import { flashFailed } from "@/lib/flash";

export function usePeminjamanIndex(peminjamans: Ref<Peminjaman[]>, meta: Ref<PaginatorMeta>) {
    // --------------------------------------------------------
    // Search & Filter (state diquery string)
    // --------------------------------------------------------

    const query = typeof window !== "undefined"
        ? new URLSearchParams(window.location.search)
        : new URLSearchParams();

    const search = ref(query.get("q") ?? "");
    const filterStatus = ref<string>(query.get("status") ?? "");

    // Label dropdown disusun dari sumber tunggal label admin (badge).
    const statusOptions = (["menunggu", "disetujui", "dipinjam", "menunggu_pengembalian"] as const).map((id) => ({
        id,
        label: peminjamanStatusLabels[id],
    }));

    const { currentPage, totalPages, total, perPage, goTo: goToPage, apply, loading } = useServerPagination({
        url: stafPath("/admin/peminjaman"),
        meta: () => meta.value,
        params: () => ({ q: search.value.trim(), status: filterStatus.value }),
    });

    watch([search, filterStatus], () => apply());

    /** Baris halaman aktif — sudah datang dari server */
    const rows = peminjamans;

    // --------------------------------------------------------
    // Modal detail (read-only)
    // --------------------------------------------------------

    // Disimpan sebagai id saja; baris segar selalu di-lookup dari `rows`
    // sehingga saat props reload (redirect/broadcast), isi modal & tombol
    // ikut kondisi terkini — tidak basi seperti salinan ref biasa.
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
    // Row yang sedang diproses (approve / reject / serahkan)
    // --------------------------------------------------------

    const rowToProcessId = ref<number | null>(null);
    const rowToProcess = computed(
        () => rows.value.find((r) => r.id === rowToProcessId.value) ?? null,
    );

    // --------------------------------------------------------
    // Serahkan (dari dropdown & modal)
    // --------------------------------------------------------

    const showSerahkanDialog = ref(false);
    const serahkanLoading = ref(false);

    function canSerahkan(row: Peminjaman): boolean {
        if (!["disetujui", "dipinjam"].includes(row.status)) {
            return false;
        }

        return (row.details ?? []).some((d) => d.status === "menunggu");
    }

    function openSerahkanDialog(row: Peminjaman) {
        rowToProcessId.value = row.id;
        showSerahkanDialog.value = true;
    }

    function confirmSerahkan() {
        if (!rowToProcess.value) return;
        serahkanLoading.value = true;

        router.post(
            stafPath(`/admin/peminjaman/${rowToProcess.value.id}/serahkan`),
            {},
            {
                onSuccess: (page) => {
                    if (flashFailed(page)) {
                        return;
                    }

                    showSerahkanDialog.value = false;
                    rowToProcessId.value = null;
                },
                onFinish: () => {
                    serahkanLoading.value = false;
                },
            },
        );
    }

    // --------------------------------------------------------
    // Batalkan pengajuan yang sudah disetujui (mis. peminjam tidak datang)
    // --------------------------------------------------------

    const showBatalkanDialog = ref(false);
    const batalkanLoading = ref(false);

    function canBatalkan(row: Peminjaman): boolean {
        return row.status === "disetujui";
    }

    function openBatalkanDialog(row: Peminjaman) {
        rowToProcessId.value = row.id;
        showBatalkanDialog.value = true;
    }

    function confirmBatalkan() {
        if (!rowToProcess.value) return;
        batalkanLoading.value = true;

        router.post(
            stafPath(`/admin/peminjaman/${rowToProcess.value.id}/batalkan`),
            {},
            {
                onSuccess: (page) => {
                    if (flashFailed(page)) {
                        return;
                    }

                    showBatalkanDialog.value = false;
                    rowToProcessId.value = null;
                },
                onFinish: () => {
                    batalkanLoading.value = false;
                },
            },
        );
    }

    // --------------------------------------------------------
    // Setujui / Tolak (dari dropdown)
    // --------------------------------------------------------

    const showApproveDialog = ref(false);
    const approving = ref(false);

    const rejectForm = useForm<{ catatan_penolakan: string }>({
        catatan_penolakan: "",
    });
    const showRejectDialog = ref(false);
    const rejecting = ref(false);

    function openApproveDialog(row: Peminjaman) {
        rowToProcessId.value = row.id;
        showApproveDialog.value = true;
    }

    function confirmApprove() {
        if (!rowToProcess.value) return;
        approving.value = true;

        router.post(
            stafPath(`/admin/peminjaman/${rowToProcess.value.id}/approve`),
            {},
            {
                onSuccess: (page) => {
                    if (flashFailed(page)) {
                        return;
                    }

                    showApproveDialog.value = false;
                    rowToProcessId.value = null;
                },
                onFinish: () => {
                    approving.value = false;
                },
            },
        );
    }

    function openRejectDialog(row: Peminjaman) {
        rowToProcessId.value = row.id;
        rejectForm.reset();
        rejectForm.clearErrors();
        showRejectDialog.value = true;
    }

    function submitReject() {
        if (!rowToProcess.value) return;
        rejecting.value = true;

        rejectForm.post(stafPath(`/admin/peminjaman/${rowToProcess.value.id}/reject`), {
            onSuccess: (page) => {
                if (flashFailed(page)) {
                    return;
                }
                rejectForm.catatan_penolakan = "";
                rejectForm.defaults();

                showRejectDialog.value = false;
                rowToProcessId.value = null;
            },
            onFinish: () => {
                rejecting.value = false;
            },
        });
    }

    return {
        search,
        filterStatus,
        statusOptions,

        rows,
        currentPage,
        totalPages,
        total,
        perPage,
        goToPage,
        loading,

        formatTanggal,

        // Row yang sedang diproses (approve / reject / serahkan)
        rowToProcess,

        // Modal detail
        selectedRow,
        showDetail,
        openDetail,
        closeDetail,

        // Approve
        showApproveDialog,
        approving,
        openApproveDialog,
        confirmApprove,

        // Reject
        rejectForm,
        showRejectDialog,
        rejecting,
        openRejectDialog,
        submitReject,

        // Serahkan
        canSerahkan,
        showSerahkanDialog,
        serahkanLoading,
        openSerahkanDialog,
        confirmSerahkan,

        // Batalkan pengajuan yang sudah disetujui
        canBatalkan,
        showBatalkanDialog,
        batalkanLoading,
        openBatalkanDialog,
        confirmBatalkan,
    };
}
