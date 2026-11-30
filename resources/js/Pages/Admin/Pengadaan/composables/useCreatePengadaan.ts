import { computed, ref, onMounted, onUnmounted } from "vue";
import { useForm, router } from "@inertiajs/vue3";
import type { RequestPayload } from "@inertiajs/core";
import { toast } from "vue-sonner";
import { periodeDariTanggal } from "@/composables/usePeriodeOptions";
import { tanggalSaja, toDatetimeLocal } from "@/utils/date";
import type { Barang } from "@/types/models";
import { postJson, firstErrorMessage } from "@/lib/http";

interface PengadaanItem {
    barang_id: number | "";
    jumlah: number | "";
    keterangan: string;
}

interface PengadaanCreateForm {
    tanggal: string;
    periode: string;
    sumber: string;
    /** Dipilih di form Create: draft = stok ditunda, selesai = stok langsung diterapkan */
    status: "draft" | "selesai";
    items: PengadaanItem[];
}

export function useCreatePengadaan(barangs: Barang[]) {
    const barangOptions = computed(() =>
        barangs.map((b) => ({
            id: b.id,
            kode_barang: b.kode_barang,
            nama_barang: b.nama_barang,
            satuan: b.satuan?.nama_satuan ?? "",
            jenis: b.jenis?.nama_jenis ?? "",
            wajibDikembalikan: b.jenis?.wajib_dikembalikan ?? true,
        })),
    );

    const satuanFor = (barangId: number | "") => {
        if (barangId === "") return "";
        return barangOptions.value.find((b) => b.id === barangId)?.satuan ?? "";
    };

    const sekarang = toDatetimeLocal(new Date());

    const form = useForm<PengadaanCreateForm>({
        tanggal: sekarang,
        periode: periodeDariTanggal(tanggalSaja(sekarang)),
        sumber: "",
        status: "selesai",
        items: [{ barang_id: "", jumlah: "", keterangan: "" }],
    });

    const addItemRow = () => {
        form.items.push({ barang_id: "", jumlah: "", keterangan: "" });
    };

    const removeItemRow = (index: number) => {
        if (form.items.length === 1) return;
        form.items.splice(index, 1);
    };

    const totalKuantitas = computed(() => form.items.reduce((sum, item) => sum + (typeof item.jumlah === "number" ? item.jumlah : 0), 0));

    const hasData = computed(() => {
        if (form.sumber.trim() !== "") return true;

        return form.items.some((item) => item.barang_id !== "" && typeof item.jumlah === "number" && item.jumlah > 0);
    });

    const isSubmitting = ref(false);

    const submit = () => {
        isSubmitting.value = true;

        form.post(stafPath("/admin/pengadaan"), {
            onFinish: () => {
                isSubmitting.value = false;
            },
        });
    };

    // --------------------------------------------------------
    // Dialog konfirmasi simpan (Draft / Selesai)
    // --------------------------------------------------------

    const showSaveDialog = ref(false);

    /** Status yang dipilih lewat tombol — menentukan teks dialog */
    const pendingStatus = ref<"draft" | "selesai">("selesai");

    const requestSubmit = (status: "draft" | "selesai") => {
        pendingStatus.value = status;
        showSaveDialog.value = true;
    };

    const confirmSubmit = () => {
        showSaveDialog.value = false;
        form.status = pendingStatus.value;
        submit();
    };

    const cancelSubmit = () => {
        showSaveDialog.value = false;
    };

    const importing = ref(false);

    // --------------------------------------------------------
    // Guard keluar halaman
    // --------------------------------------------------------

    const showLeaveDialog = ref(false);
    const isLeaving = ref(false);
    const pendingVisit = ref<{
        url: string | URL;
        method: string;
        data?: RequestPayload;
    } | null>(null);

    const confirmLeave = () => {
        showLeaveDialog.value = false;

        const visit = pendingVisit.value;
        pendingVisit.value = null;

        if (!visit) {
            isLeaving.value = false;
            return;
        }

        isLeaving.value = true;

        router.visit(visit.url, {
            method: visit.method as "get" | "post" | "put" | "patch" | "delete",
            data: visit.data,
        });
    };

    const cancelLeave = () => {
        showLeaveDialog.value = false;
        pendingVisit.value = null;
    };

    let unsubscribeLeave: (() => void) | undefined;

    onMounted(() => {
        unsubscribeLeave = router.on("before", (event) => {
            if (form.processing || isSubmitting.value || isLeaving.value) {
                return;
            }

            // Logout lewat navbar tidak perlu dialog konfirmasi keluar
            if (event.detail.visit.method === "post" && event.detail.visit.url.pathname === "/logout") {
                return;
            }

            event.preventDefault();

            const visit = event.detail.visit;

            pendingVisit.value = {
                url: visit.url,
                method: visit.method,
                data: visit.data,
            };

            showLeaveDialog.value = true;
        });
    });

    onUnmounted(() => {
        unsubscribeLeave?.();
    });

    const onFileChange = async (event: Event) => {
        const target = event.target as HTMLInputElement;
        const file = target.files?.[0];

        if (!file) {
            return;
        }

        importing.value = true;

        const formData = new FormData();
        formData.append("file", file);

        try {
            const data = await postJson<{
                items?: { barang_id: number; jumlah: number }[];
                gagal?: string[];
            }>(stafPath("/admin/pengadaan/parse-excel"), formData);

            // Buang baris placeholder kosong agar data import menyatu dengan
            // baris yang sudah diisi manual (tanpa baris kosong pemisah).
            if ((data.items ?? []).length > 0) {
                form.items = form.items.filter((row) => row.barang_id !== "");
            }

            for (const item of data.items ?? []) {
                const existing = form.items.find((row) => row.barang_id === item.barang_id);

                if (existing) {
                    existing.jumlah = (typeof existing.jumlah === "number" ? existing.jumlah : 0) + item.jumlah;
                } else {
                    form.items.push({
                        barang_id: item.barang_id,
                        jumlah: item.jumlah,
                        keterangan: "",
                    });
                }
            }

            const gagal = data.gagal ?? [];

            if (gagal.length > 0) {
                toast.warning("Warning", {
                    description: `${gagal.length} barang tidak cocok dengan data yang telah terdaftar`,
                });
            } else {
                toast.success("Sukses", {
                    description: `${(data.items ?? []).length} barang berhasil dibaca dari file.`,
                });
            }
        } catch (error) {
            toast.error("Error", {
                description: firstErrorMessage(
                    error,
                    "Gagal membaca file. Pastikan formatnya benar.",
                ),
            });
        } finally {
            importing.value = false;
            target.value = "";
        }
    };

    return {
        form,
        barangOptions,
        satuanFor,
        addItemRow,
        removeItemRow,
        totalKuantitas,
        hasData,
        submit,
        isSubmitting,
        showSaveDialog,
        pendingStatus,
        requestSubmit,
        confirmSubmit,
        cancelSubmit,
        importing,
        onFileChange,
        showLeaveDialog,
        pendingVisit,
        isLeaving,
        confirmLeave,
        cancelLeave,
    };
}
