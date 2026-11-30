import { ref } from "vue";
import { useKeranjang, type CartItem } from "@/Pages/User/AlatBahan/composables/useKeranjang";

/** Durasi tampil notifikasi "Urungkan" (ms). */
export const UNDO_DURATION = 5000;

/**
 * Alur hapus barang dengan kesempatan mengurungkan.
 *
 * Barang langsung dihapus dari keranjang, lalu sebuah notifikasi tampil
 * selama `UNDO_DURATION`. Menekan "Urungkan" mengembalikan barang ke posisi
 * semula; membiarkan notifikasi habis berarti penghapusan permanen.
 *
 * Hanya satu penghapusan yang bisa di-urungkan dalam satu waktu: bila barang
 * lain dihapus saat notifikasi masih tampil, penghapusan sebelumnya dianggap
 * final dan notifikasi berganti ke barang yang baru.
 */
export function useUndoHapus() {
    const { hapus, pulihkan } = useKeranjang();

    const undoOpen = ref(false);
    const undoToken = ref(0);
    const undoMessage = ref("Barang dihapus");

    let tersimpan: { item: CartItem; index: number } | null = null;

    const hapusDenganUrungkan = (barangId: number) => {
        const hasil = hapus(barangId);

        if (!hasil) {
            return;
        }

        tersimpan = hasil;
        undoMessage.value = "Barang dihapus";
        undoToken.value += 1;
        undoOpen.value = true;
    };

    const urungkan = () => {
        if (tersimpan) {
            pulihkan(tersimpan.item, tersimpan.index);
        }

        tersimpan = null;
        undoOpen.value = false;
    };

    const selesai = () => {
        tersimpan = null;
        undoOpen.value = false;
    };

    return {
        undoOpen,
        undoToken,
        undoMessage,
        hapusDenganUrungkan,
        urungkan,
        selesai,
    };
}
