import { computed, ref, type Ref } from "vue";
import { router } from "@inertiajs/vue3";
import type { Peminjaman } from "@/types/models";
import { useUserRoute } from "@/composables/useUserRoute";
import { tanggalPinjamSudahLewat } from "@/composables/usePeminjaman";
import { flashFailed } from "@/lib/flash";

// DETAIL RIWAYAT PINJAMAN (mahasiswa): aturan bisnis status,
// state dialog konfirmasi, submit ajukan pengembalian

export function useDetail(peminjaman: Ref<Peminjaman>, onSuccess?: () => void) {
    const to = useUserRoute();

    // --------------------------------------------------------
    // Aturan bisnis (dikirim ke component sebagai props boolean)
    // --------------------------------------------------------

    const dipinjamItems = computed(() => (peminjaman.value.details ?? []).filter((d) => d.status === "dipinjam"));

    const hasBelumDiserahkan = computed(() => (peminjaman.value.details ?? []).some((d) => d.status === "menunggu"));

    const showSerahNote = computed(() => peminjaman.value.status === "disetujui" && hasBelumDiserahkan.value);

    const showReturnNote = computed(() => peminjaman.value.status === "menunggu_pengembalian");

    const canSubmitReturn = computed(
        () =>
            (peminjaman.value.status === "disetujui" || peminjaman.value.status === "dipinjam") &&
            dipinjamItems.value.length > 0,
    );

    // Pembatalan hanya boleh saat pengajuan belum diverifikasi admin.
    const canCancel = computed(() => peminjaman.value.status === "menunggu");

    // Tanggal boleh diubah selama pengajuan belum diproses admin.
    const canEditTanggal = computed(() => peminjaman.value.status === "menunggu");

    const tanggalLewat = computed(() => tanggalPinjamSudahLewat(peminjaman.value));

    // --------------------------------------------------------
    // Modal ubah tanggal
    // --------------------------------------------------------

    const showUbahTanggal = ref(false);

    function openUbahTanggal() {
        showUbahTanggal.value = true;
    }

    function closeUbahTanggal() {
        showUbahTanggal.value = false;
    }

    // --------------------------------------------------------
    // Dialog konfirmasi + submit pengembalian
    // --------------------------------------------------------

    const showConfirmReturn = ref(false);
    const submitting = ref(false);
    const submitError = ref<string | null>(null);

    function confirmSubmitReturn() {
        submitError.value = null;
        submitting.value = true;

        router.post(
            to("ajukan-pengembalian", peminjaman.value.id),
            {},
            {
                preserveScroll: true,
                onSuccess: (page) => {
                    if (flashFailed(page)) {
                        return;
                    }

                    showConfirmReturn.value = false;
                    onSuccess?.();
                },
                onError: (err) => {
                    submitError.value = err.items ?? "Gagal mengajukan pengembalian.";
                },
                onFinish: () => {
                    submitting.value = false;
                },
            },
        );
    }

    // --------------------------------------------------------
    // Dialog konfirmasi + submit pembatalan
    // --------------------------------------------------------

    const showConfirmCancel = ref(false);
    const cancelling = ref(false);
    const cancelError = ref<string | null>(null);

    function confirmCancel() {
        cancelError.value = null;
        cancelling.value = true;

        router.post(
            to("batalkan", peminjaman.value.id),
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    showConfirmCancel.value = false;
                },
                onError: (err) => {
                    cancelError.value = err.pembatalan ?? "Gagal membatalkan pengajuan.";
                },
                onFinish: () => {
                    cancelling.value = false;
                },
            },
        );
    }

    return {
        dipinjamItems,
        showSerahNote,
        showReturnNote,
        canSubmitReturn,
        canCancel,
        canEditTanggal,
        tanggalLewat,
        showUbahTanggal,
        openUbahTanggal,
        closeUbahTanggal,
        showConfirmReturn,
        submitting,
        submitError,
        confirmSubmitReturn,
        showConfirmCancel,
        cancelling,
        cancelError,
        confirmCancel,
    };
}
