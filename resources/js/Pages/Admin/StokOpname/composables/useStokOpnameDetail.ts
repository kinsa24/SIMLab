import { ref, computed } from "vue";
import { useForm } from "@inertiajs/vue3";
import type { StokOpname, StokOpnameItem } from "@/types/models";
import { formatTanggalWaktu as formatTanggal, tanggalSaja, toDatetimeLocal } from "@/utils/date";
import { statusInfo } from "@/utils/stokOpnameStatus";
import { hitungSelisih, statusSelisih } from "@/utils/stokOpname";
import { useStokOpnameFilters } from "./useStokOpnameFilters";
import { useStokOpnameFinalize } from "./useStokOpnameFinalize";
import { useUnsavedChangesGuard } from "@/composables/useUnsavedChangesGuard";

interface EditItem {
    id: number;
    barang_id: number;
    stok_sistem: number;
    terpinjam: number;
    stok_fisik: number;
    stok_bekas_sistem: number;
    stok_bekas_fisik: number;
    keterangan: string;
    keterangan_bekas: string;
}

export interface Ringkasan {
    total: number;
    sesuai: number;
    kurang: number;
    lebih: number;
}

export function useStokOpnameDetail(
    opname: StokOpname,
    terpinjamBekasMap: Record<string, number> = {},
) {
    const itemLookup = new Map<number, StokOpnameItem>();

    for (const item of opname.items ?? []) {
        itemLookup.set(item.id, item);
    }

    const editForm = useForm<{ tanggal_opname: string; items: EditItem[] }>({
        tanggal_opname: toDatetimeLocal(opname.tanggal_opname),
        items: (opname.items ?? []).map((item) => {
            const bekasSistem = item.stok_bekas_sistem ?? 0;

            return {
                id: item.id,
                barang_id: item.barang_id,
                stok_sistem: item.stok_sistem,
                terpinjam: item.terpinjam,
                stok_fisik: item.stok_fisik,
                stok_bekas_sistem: bekasSistem,
                stok_bekas_fisik: item.stok_bekas_fisik ?? bekasSistem,
                keterangan: item.keterangan ?? "",
                keterangan_bekas: item.keterangan_bekas ?? "",
            };
        }),
    });

    const itemsWithStatus = computed(() =>
        editForm.items.map((item, index) => {
            const stokFisik = typeof item.stok_fisik === "number" ? item.stok_fisik : 0;
            const selisih = hitungSelisih(stokFisik, item.stok_sistem);
            const original = itemLookup.get(item.id);
            const isAlat = original?.barang?.jenis?.wajib_dikembalikan ?? false;

            // Snapshot bekas hanya ada untuk alat. Data lama bisa saja belum
            // punya snapshot, jadi nilai 0 dipakai sebagai titik awal.
            const stokBekasFisik =
                typeof item.stok_bekas_fisik === "number" ? item.stok_bekas_fisik : 0;
            const selisihBekas = isAlat
                ? hitungSelisih(stokBekasFisik, item.stok_bekas_sistem)
                : null;

            return {
                ...item,
                editIndex: index,
                is_alat: isAlat,
                kode_barang: original?.barang?.kode_barang ?? "",
                nama_barang: original?.barang?.nama_barang ?? "",
                nama_jenis: original?.barang?.jenis?.nama_jenis ?? "",
                jenis_id: original?.barang?.jenis?.id ?? null,
                satuan: original?.barang?.satuan?.nama_satuan ?? "",
                terpinjam_bekas: isAlat
                    ? (terpinjamBekasMap[item.barang_id] ?? 0)
                    : 0,
                selisih,
                status: statusInfo(selisih),
                statusKey: statusSelisih(selisih),
                selisih_bekas: selisihBekas,
                status_bekas: selisihBekas === null ? null : statusInfo(selisihBekas),
                statusBekasKey: selisihBekas === null ? null : statusSelisih(selisihBekas),
            };
        }),
    );

    const { search, hanyaSelisih, filters, filterGroups, activeFilters, removeFilter, clearAllFilters, filteredItems } =
        useStokOpnameFilters(itemsWithStatus);

    // --------------------------------------------------------
    // Tab "Barang Bekas": hanya alat, dengan kata kunci dan filter
    // selisih terpisah agar tidak mengubah tampilan tab pengadaan.
    // `selisih` pada baris bekas diarahkan ke selisih bekas supaya
    // komposisi filter yang sama bisa dipakai ulang.
    // --------------------------------------------------------
    const bekasItems = computed(() =>
        itemsWithStatus.value
            .filter((item) => item.is_alat)
            .map((item) => ({ ...item, selisih: item.selisih_bekas ?? 0 })),
    );

    const {
        search: bekasSearch,
        hanyaSelisih: bekasHanyaSelisih,
        filters: bekasFilters,
        activeFilters: bekasActiveFilters,
        removeFilter: bekasRemoveFilter,
        clearAllFilters: bekasClearAllFilters,
        filteredItems: bekasFilteredItems,
    } = useStokOpnameFilters(bekasItems);

    // Ringkasan live mengikuti editForm (belum tentu sama dengan data tersimpan)
    const ringkasan = computed<Ringkasan>(() => {
        const counts = { total: itemsWithStatus.value.length, sesuai: 0, kurang: 0, lebih: 0 };

        for (const item of itemsWithStatus.value) {
            if (item.statusKey === "kurang") counts.kurang++;
            else if (item.statusKey === "lebih") counts.lebih++;
            else counts.sesuai++;
        }

        return counts;
    });

    const hasChanges = computed(() =>
        editForm.tanggal_opname !== toDatetimeLocal(opname.tanggal_opname) ||
        editForm.items.some((item) => {
            const original = itemLookup.get(item.id);

            if (!original) return false;

            const bekasAsli = original.stok_bekas_fisik ?? original.stok_bekas_sistem ?? 0;

            return (
                item.stok_fisik !== original.stok_fisik ||
                item.keterangan !== (original.keterangan ?? "") ||
                item.keterangan_bekas !== (original.keterangan_bekas ?? "") ||
                ((original.barang?.jenis?.wajib_dikembalikan ?? false)
                    ? item.stok_bekas_fisik !== bekasAsli
                    : false)
            );
        }),
    );

    const isSubmitting = ref(false);

    const submit = () => {
        isSubmitting.value = true;

        editForm.put(stafPath(`/admin/stok-opname/${tanggalSaja(opname.tanggal_opname)}/${opname.id}`), {
            onFinish: () => {
                isSubmitting.value = false;
            },
        });
    };

    // --------------------------------------------------------
    // Dialog konfirmasi simpan
    // --------------------------------------------------------

    const showConfirmDialog = ref(false);

    const requestSubmit = () => {
        showConfirmDialog.value = true;
    };

    const confirmSubmit = () => {
        showConfirmDialog.value = false;
        submit();
    };

    const {
        isEditable,
        finalizing,
        showFinalizeDialog,
        requestFinalize,
        confirmFinalize,
    } = useStokOpnameFinalize(opname);

    const {
        showLeaveDialog,
        isLeaving,
        pendingVisit,
        confirmLeave,
        cancelLeave,
    } = useUnsavedChangesGuard({
        hasChanges,
        isBusy: () => editForm.processing || isSubmitting.value,
    });

    return {
        editForm,
        itemsWithStatus,
        filteredItems,
        bekasItems,
        bekasFilteredItems,
        bekasSearch,
        bekasHanyaSelisih,
        bekasFilters,
        bekasActiveFilters,
        bekasRemoveFilter,
        bekasClearAllFilters,
        ringkasan,
        search,
        hanyaSelisih,
        filters,
        filterGroups,
        activeFilters,
        removeFilter,
        clearAllFilters,
        hasChanges,
        isSubmitting,
        showConfirmDialog,
        requestSubmit,
        confirmSubmit,
        submit,
        isEditable,
        finalizing,
        showFinalizeDialog,
        requestFinalize,
        confirmFinalize,
        showLeaveDialog,
        isLeaving,
        pendingVisit,
        confirmLeave,
        cancelLeave,
        formatTanggal,
    };
}
