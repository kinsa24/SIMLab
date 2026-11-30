import { computed, ref, watch, type Ref } from "vue";
import { router } from "@inertiajs/vue3";
import { toast } from "vue-sonner";
import { useServerPagination } from "@/composables/useServerPagination";
import { rolePeminjamLabel } from "@/composables/usePeminjaman";
import type { PaginatorMeta, RequestBarang } from "@/types/models";

/** Opsi enum dari backend: [{ value, label }]. */
export interface OpsiApi {
    value: string;
    label: string;
}

/** Barang katalog yang mirip (hasil cek-serupa / show). */
export interface BarangSerupa {
    id: number;
    nama_barang: string;
    kode_barang: string | null;
}

/**
 * Logika halaman admin "Request Barang": pencarian/filter dengan paginasi
 * server, modal detail (diambil dari endpoint show), dan keputusan
 * setujui/tolak/tandai tersedia. Toast ditampilkan di sisi Vue lewat
 * onSuccess/onError.
 */
export function useRequestBarangAdmin(
    requests: Ref<RequestBarang[]>,
    meta: Ref<PaginatorMeta>,
    statusOptionsApi: OpsiApi[],
    kebutuhanOptionsApi: OpsiApi[],
) {
    /* ── Pencarian & filter (state diquery string) ── */
    const query = typeof window !== "undefined"
        ? new URLSearchParams(window.location.search)
        : new URLSearchParams();

    const search = ref(query.get("q") ?? "");
    const filterStatus = ref(query.get("status") ?? "");
    const filterKebutuhan = ref(query.get("kebutuhan") ?? "");

    // FilterDropdown memakai bentuk { id, label }.
    const statusOptions = statusOptionsApi.map((o) => ({ id: o.value, label: o.label }));
    const kebutuhanOptions = kebutuhanOptionsApi.map((o) => ({ id: o.value, label: o.label }));

    /** Label kebutuhan dari satu sumber opsi backend (tanpa hardcode). */
    const kebutuhanLabel = (value?: string | null): string =>
        kebutuhanOptionsApi.find((o) => o.value === value)?.label ?? (value ?? "-");

    const { currentPage, totalPages, total, perPage, goTo: goToPage, apply, loading } = useServerPagination({
        url: stafPath("/admin/request-barang"),
        meta: () => meta.value,
        params: () => ({
            q: search.value.trim(),
            status: filterStatus.value,
            kebutuhan: filterKebutuhan.value,
        }),
    });

    watch([search, filterStatus, filterKebutuhan], () => apply());

    /** Baris halaman aktif — sudah datang dari server. */
    const rows = requests;

    /* ── Modal detail ── */
    const selectedId = ref<number | null>(null);
    const showDetail = ref(false);
    const detail = ref<RequestBarang | null>(null);
    const serupa = ref<BarangSerupa[]>([]);
    const detailLoading = ref(false);
    const detailError = ref<string | null>(null);

    // Catatan admin untuk keputusan (v-model kolom di modal).
    const catatan = ref("");
    const decisionError = ref<string | null>(null);
    const approving = ref(false);
    const rejecting = ref(false);
    const markingTersedia = ref(false);

    /** Modal aksi hanya untuk request yang masih menunggu. */
    const bisaDiputuskan = computed(() => detail.value?.status === "menunggu");

    /* ── Aksi cepat dari baris tabel (dropdown "Aksi") ── */
    const rowToProcess = ref<RequestBarang | null>(null);
    const showApproveDialog = ref(false);
    const showRejectDialog = ref(false);
    const showTersediaDialog = ref(false);
    const rejectCatatan = ref("");
    const rejectError = ref<string | null>(null);

    function openApproveDialog(row: RequestBarang) {
        rowToProcess.value = row;
        showApproveDialog.value = true;
    }

    function confirmApprove() {
        if (!rowToProcess.value) {
            return;
        }

        approving.value = true;

        router.post(
            stafPath(`/request-barang/${rowToProcess.value.id}/approve`),
            { catatan_admin: "" },
            {
                preserveScroll: true,
                onSuccess: () => {
                    toast.success("Request disetujui");
                    showApproveDialog.value = false;
                },
                onError: (errors) => {
                    toast.error(errors.status ?? "Gagal memproses keputusan.");
                },
                onFinish: () => {
                    approving.value = false;
                },
            },
        );
    }

    function openRejectDialog(row: RequestBarang) {
        rowToProcess.value = row;
        rejectCatatan.value = "";
        rejectError.value = null;
        showRejectDialog.value = true;
    }

    function submitReject() {
        if (!rowToProcess.value) {
            return;
        }

        const isian = rejectCatatan.value.trim();

        // Tolak wajib catatan: cegah kirim dari sisi klien, pesan di dialog.
        if (isian === "") {
            rejectError.value = "Catatan admin wajib diisi saat menolak request.";
            return;
        }

        rejecting.value = true;

        router.post(
            stafPath(`/request-barang/${rowToProcess.value.id}/reject`),
            { catatan_admin: isian },
            {
                preserveScroll: true,
                onSuccess: () => {
                    toast.success("Request ditolak");
                    showRejectDialog.value = false;
                },
                onError: (errors) => {
                    rejectError.value = errors.catatan_admin ?? errors.status ?? "Gagal memproses keputusan.";
                },
                onFinish: () => {
                    rejecting.value = false;
                },
            },
        );
    }

    function openTersediaDialog(row: RequestBarang) {
        rowToProcess.value = row;
        showTersediaDialog.value = true;
    }

    function confirmTersedia() {
        if (!rowToProcess.value) {
            return;
        }

        markingTersedia.value = true;

        router.post(
            stafPath(`/request-barang/${rowToProcess.value.id}/tersedia`),
            { catatan_admin: "" },
            {
                preserveScroll: true,
                onSuccess: () => {
                    toast.success("Request ditandai tersedia");
                    showTersediaDialog.value = false;
                },
                onError: (errors) => {
                    toast.error(errors.status ?? "Gagal memproses keputusan.");
                },
                onFinish: () => {
                    markingTersedia.value = false;
                },
            },
        );
    }

    async function openDetail(row: RequestBarang) {
        selectedId.value = row.id;
        showDetail.value = true;

        // Tampilkan data list lebih dulu, lalu lengkapi dari endpoint show.
        detail.value = row;
        serupa.value = [];
        catatan.value = row.catatan_admin ?? "";
        decisionError.value = null;
        detailError.value = null;
        detailLoading.value = true;

        try {
            const { data } = await window.axios.get<{ request: RequestBarang; serupa: BarangSerupa[] }>(
                stafPath(`/request-barang/${row.id}`),
            );

            // Abaikan hasil basi bila modal sudah ditutup atau pindah baris.
            if (selectedId.value !== row.id) {
                return;
            }

            detail.value = data.request;
            serupa.value = data.serupa ?? [];
        } catch {
            if (selectedId.value !== row.id) {
                return;
            }

            detailError.value = "Gagal memuat detail request.";
        } finally {
            if (selectedId.value === row.id) {
                detailLoading.value = false;
            }
        }
    }

    function closeDetail() {
        showDetail.value = false;
        selectedId.value = null;
        detail.value = null;
        serupa.value = [];
        detailLoading.value = false;
        detailError.value = null;
        decisionError.value = null;
    }

    function putuskan(status: "disetujui" | "ditolak" | "tersedia") {
        if (!detail.value) {
            return;
        }

        decisionError.value = null;
        const isian = catatan.value.trim();

        // Tolak wajib catatan: cegah kirim dari sisi klien, pesan di bawah kolom.
        if (status === "ditolak" && isian === "") {
            decisionError.value = "Catatan admin wajib diisi saat menolak request.";
            return;
        }

        const flag = status === "disetujui"
            ? approving
            : status === "tersedia"
                ? markingTersedia
                : rejecting;
        flag.value = true;

        const aksi = {
            disetujui: { path: "approve", pesan: "Request disetujui" },
            ditolak: { path: "reject", pesan: "Request ditolak" },
            tersedia: { path: "tersedia", pesan: "Request ditandai tersedia" },
        }[status];

        router.post(
            stafPath(`/request-barang/${detail.value.id}/${aksi.path}`),
            { catatan_admin: isian },
            {
                preserveScroll: true,
                onSuccess: () => {
                    toast.success(aksi.pesan);
                    closeDetail();
                },
                onError: (errors) => {
                    decisionError.value = errors.catatan_admin ?? errors.status ?? "Gagal memproses keputusan.";
                },
                onFinish: () => {
                    flag.value = false;
                },
            },
        );
    }

    const approve = () => putuskan("disetujui");
    const reject = () => putuskan("ditolak");
    const markTersedia = () => putuskan("tersedia");

    return {
        // filter & pagination
        search,
        filterStatus,
        filterKebutuhan,
        statusOptions,
        kebutuhanOptions,
        kebutuhanLabel,
        rows,
        currentPage,
        totalPages,
        total,
        perPage,
        goToPage,
        loading,

        // modal detail
        detail,
        serupa,
        showDetail,
        detailLoading,
        detailError,
        openDetail,
        closeDetail,

        // keputusan
        catatan,
        decisionError,
        approving,
        rejecting,
        markingTersedia,
        bisaDiputuskan,
        approve,
        reject,
        markTersedia,

        // aksi cepat dari baris tabel
        rowToProcess,
        showApproveDialog,
        showRejectDialog,
        showTersediaDialog,
        rejectCatatan,
        rejectError,
        openApproveDialog,
        confirmApprove,
        openRejectDialog,
        submitReject,
        openTersediaDialog,
        confirmTersedia,

        // util
        rolePeminjamLabel,
    };
}
