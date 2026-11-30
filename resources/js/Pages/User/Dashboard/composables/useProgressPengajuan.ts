import { computed, toValue, type MaybeRefOrGetter } from "vue";
import { Ban, Check, Clock, X } from "lucide-vue-next";
import type { PengajuanDashboard } from "@/types/models";
import { STEPS_KEMBALI, STEPS_PINJAM } from "./progressPengajuanStatus";

export type ProgressInput = Pick<PengajuanDashboard, "status" | "jumlah_barang">;

/**
 * Posisi langkah pada stepper.
 * - selesai: indeks langkah terakhir yang benar-benar rampung (-1 = belum ada).
 * - aktif: indeks langkah yang sedang diproses (-1 = tidak ada, mis. sudah final).
 * Dua nilai dipisah supaya langkah yang baru "diajukan" tidak ikut dicentang.
 */
type PosisiLangkah = { selesai: number; aktif: number };

function posisiLangkah(status: string): PosisiLangkah {
    switch (status) {
        // Menunggu persetujuan admin: baru sampai "Diajukan".
        case "menunggu":
            return { selesai: 0, aktif: -1 };
        // Sudah diverifikasi: menunggu penyerahan barang.
        case "disetujui":
            return { selesai: 1, aktif: 2 };
        // Barang sudah diambil dan sedang dipinjam.
        case "dipinjam":
            return { selesai: 2, aktif: 3 };
        // Pengajuan pengembalian dikirim, belum dicek admin.
        case "menunggu_pengembalian":
            return { selesai: 0, aktif: 1 };
        case "selesai":
            return { selesai: 2, aktif: -1 };
        default:
            return { selesai: 0, aktif: -1 };
    }
}

export function useProgressPengajuan(pengajuan: MaybeRefOrGetter<ProgressInput>) {
    const data = computed(() => toValue(pengajuan));

    // Pengajuan final yang tidak punya progres lanjutan: ditolak admin
    // maupun dibatalkan sendiri oleh peminjam.
    const gagal = computed(
        () => data.value.status === "ditolak" || data.value.status === "dibatalkan",
    );
    const modeKembali = computed(
        () => data.value.status === "menunggu_pengembalian" || data.value.status === "selesai",
    );
    const langkah = computed(() => (modeKembali.value ? STEPS_KEMBALI : STEPS_PINJAM));
    const posisi = computed(() => posisiLangkah(data.value.status));
    const idxSelesai = computed(() => posisi.value.selesai);
    const idxAktif = computed(() => posisi.value.aktif);

    const judul = computed(() => {
        switch (data.value.status) {
            case "menunggu":
                return "Pengajuan menunggu persetujuan";
            case "disetujui":
                return "Pengajuanmu sudah diverifikasi";
            case "dipinjam":
                return "Barang sedang kamu pinjam";
            case "ditolak":
                return "Pengajuanmu ditolak";
            case "dibatalkan":
                return "Pengajuan dibatalkan";
            case "menunggu_pengembalian":
                return "Pengembalian sedang diproses";
            case "selesai":
                return "Pengembalian selesai";
            default:
                return "";
        }
    });

    const sub = computed(() => {
        const barang = `${data.value.jumlah_barang} barang`;
        switch (data.value.status) {
            case "menunggu":
                return `${barang} · Menunggu persetujuan admin.`;
            case "disetujui":
                return `${barang} · Silakan ambil di lab sesuai jam layanan.`;
            case "dipinjam":
                return `${barang} · Jangan lupa dikembalikan tepat waktu.`;
            case "ditolak":
                return "Silakan lihat detail untuk mengetahui alasan penolakan.";
            case "dibatalkan":
                return "Pengajuan dibatalkan sebelum diverifikasi admin.";
            case "menunggu_pengembalian":
                return "Segera kembalikan barang ke Laboratorium untuk diproses oleh admin.";
            case "selesai":
                return "Terima kasih sudah mengembalikan barang tepat waktu.";
            default:
                return "";
        }
    });

    const judulIcon = computed(() => {
        if (data.value.status === "dibatalkan") return Ban;
        if (data.value.status === "ditolak") return X;
        return data.value.status === "selesai" ? Check : Clock;
    });

    return { gagal, langkah, idxSelesai, idxAktif, judul, sub, judulIcon };
}
