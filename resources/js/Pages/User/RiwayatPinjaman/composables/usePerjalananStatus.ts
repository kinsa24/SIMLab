import { toValue, type MaybeRefOrGetter } from "vue";
import { useProgressPengajuan } from "@/Pages/User/Dashboard/composables/useProgressPengajuan";
import type { Peminjaman } from "@/types/models";

// Perjalanan status di Riwayat Pinjaman: memakai ulang composable
// dashboard, datanya cuma diadaptasi dari Peminjaman

export type PerjalananInput = Pick<Peminjaman, "status" | "jumlah_item">;

export function usePerjalananStatus(peminjaman: MaybeRefOrGetter<PerjalananInput>) {
    return useProgressPengajuan(() => {
        const p = toValue(peminjaman);

        return {
            status: p.status,
            jumlah_barang: p.jumlah_item,
        };
    });
}
