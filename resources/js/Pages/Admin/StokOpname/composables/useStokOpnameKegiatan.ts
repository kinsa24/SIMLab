import { ref, type Ref } from "vue";
import { router } from "@inertiajs/vue3";
import type { StokOpname } from "@/types/models";
import { formatTanggalWaktu as formatTanggal, tanggalSaja } from "@/utils/date";

/**
 * Halaman detail identitas Stok Opname: daftar opname per laboratorium.
 * Jumlah laboratorium sedikit (satu baris per lab), jadi tanpa paginasi server.
 */
export function useStokOpnameKegiatan(opnames: Ref<StokOpname[]>) {
    const rows = opnames;

    const showDeleteDialog = ref(false);
    const rowToDelete = ref<StokOpname | null>(null);

    const openDeleteDialog = (row: StokOpname) => {
        rowToDelete.value = row;
        showDeleteDialog.value = true;
    };

    const confirmDelete = () => {
        if (!rowToDelete.value) return;

        router.delete(
            stafPath(`/admin/stok-opname/${tanggalSaja(rowToDelete.value.tanggal_opname)}/${rowToDelete.value.id}`),
            {
                onFinish: () => {
                    showDeleteDialog.value = false;
                    rowToDelete.value = null;
                },
            },
        );
    };

    return {
        rows,
        showDeleteDialog,
        rowToDelete,
        openDeleteDialog,
        confirmDelete,
        formatTanggal,
    };
}
