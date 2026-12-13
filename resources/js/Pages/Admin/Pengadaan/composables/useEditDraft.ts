import { computed, ref, watch } from "vue";
import { useForm } from "@inertiajs/vue3";
import type { Barang, Pengadaan, BarangMasuk } from "@/types/models";
import { useUnsavedChangesGuard } from "@/composables/useUnsavedChangesGuard";
import { tanggalSaja } from "@/utils/date";

type ItemRow = { barang_id: number | ""; jumlah: number | ""; keterangan: string };

export function useEditDraft(pengadaan: Pengadaan, barangs: Barang[]) {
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

    const seedRows = (items?: BarangMasuk[]): ItemRow[] =>
        (items ?? []).map((item) => ({
            barang_id: item.barang_id as number | "",
            jumlah: item.jumlah as number | "",
            keterangan: item.keterangan ?? "",
        }));

    const toFormRows = (rows: ItemRow[]): ItemRow[] =>
        rows.length > 0 ? rows.map((r) => ({ ...r })) : [{ barang_id: "", jumlah: "", keterangan: "" }];

    const initialItems = ref<ItemRow[]>(seedRows(pengadaan.barang_masuks));

    const form = useForm<{ sumber: string; periode: string; items: ItemRow[] }>({
        sumber: pengadaan.sumber ?? "",
        periode: pengadaan.periode,
        items: toFormRows(initialItems.value),
    });

    // Setelah simpan (draft/selesai) Inertia redirect balik ke halaman yang sama
    // tanpa me-remount — sinkronkan snapshot & baris form dari props terbaru.
    watch(
        () => pengadaan.barang_masuks,
        (items) => {
            initialItems.value = seedRows(items);
            form.items = toFormRows(initialItems.value);
            form.clearErrors();
        },
    );

    // Periode ikut disinkronkan setelah simpan karena halaman detail tidak
    // di-remount saat Inertia mengembalikan props terbaru.
    watch(
        () => pengadaan.periode,
        (periode) => {
            form.periode = periode;
        },
    );

    const addItemRow = () => {
        form.items.push({ barang_id: "", jumlah: "", keterangan: "" });
    };

    const removeItemRow = (index: number) => {
        if (form.items.length === 1) return;
        form.items.splice(index, 1);
    };

    const hasChanges = computed(() => {
        const key = (rows: ItemRow[]) =>
            JSON.stringify(
                rows
                    .filter((i) => i.barang_id !== "")
                    .map((i) => ({
                        barang_id: i.barang_id,
                        jumlah: typeof i.jumlah === "number" ? i.jumlah : 0,
                        keterangan: i.keterangan.trim(),
                    }))
                    .sort((a, b) => Number(a.barang_id) - Number(b.barang_id)),
            );

        return (
            key(form.items) !== key(initialItems.value) ||
            form.sumber.trim() !== (pengadaan.sumber ?? "").trim() ||
            form.periode.trim() !== pengadaan.periode.trim()
        );
    });

    // Flag bypass guard "Keluar dari halaman?": form.put memicu router.on("before")
    // sebelum form.processing true, jadi guard salah mengira navigasi keluar.
    const bypassLeave = ref(false);

    watch(
        () => form.processing,
        (processing) => {
            if (!processing) bypassLeave.value = false;
        },
    );

    const showDraftDialog = ref(false);

    const requestDraft = () => {
        showDraftDialog.value = true;
    };

    const confirmDraft = () => {
        showDraftDialog.value = false;
        bypassLeave.value = true;

        form.items = form.items.filter((i) => i.barang_id !== "");

        form.put(stafPath(`/admin/pengadaan/${tanggalSaja(pengadaan.tanggal)}/${pengadaan.id}/simpan-draft`));
    };

    const showSaveDialog = ref(false);

    const requestSave = () => {
        showSaveDialog.value = true;
    };

    const confirmSave = () => {
        showSaveDialog.value = false;
        bypassLeave.value = true;

        form.items = form.items.filter((i) => i.barang_id !== "");

        form.put(stafPath(`/admin/pengadaan/${tanggalSaja(pengadaan.tanggal)}/${pengadaan.id}/simpan-selesai`));
    };

    const {
        showLeaveDialog,
        isLeaving,
        pendingVisit,
        confirmLeave,
        cancelLeave,
    } = useUnsavedChangesGuard({
        hasChanges,
        isBusy: () => form.processing || bypassLeave.value,
    });

    return {
        form,
        barangOptions,
        satuanFor,
        addItemRow,
        removeItemRow,
        hasChanges,
        showDraftDialog,
        requestDraft,
        confirmDraft,
        showSaveDialog,
        requestSave,
        confirmSave,
        showLeaveDialog,
        isLeaving,
        pendingVisit,
        confirmLeave,
        cancelLeave,
    };
}
