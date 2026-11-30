import { AlertTriangle, Ban, Check, Clock, PackageCheck, X } from "lucide-vue-next";

// Format tanggal: sumber tunggal di @/utils/date
import { formatTanggal } from "@/utils/date";
export { formatTanggal };

import type { Peminjaman, PeminjamanDetail } from "@/types/models";

// Label tujuan peminjaman — satu sumber untuk semua halaman
export function peminjamanTujuanLabel(tujuan?: string | null): string {
    if (tujuan === "praktikum") return "Praktikum";
    if (tujuan === "workshop") return "Workshop";

    return "Penelitian";
}

// Label role peminjam, diambil dari kolom `role` tabel users.
export function rolePeminjamLabel(role?: string | null): string {
    if (role === "dosen") return "Dosen";
    if (role === "mahasiswa") return "Mahasiswa";

    return "-";
}

export function formatPeriodePeminjaman(
    tujuan: string | null | undefined,
    tanggalPinjam: string | null | undefined,
    tanggalRencanaKembali: string | null | undefined,
): string {
    const pinjam = formatTanggal(tanggalPinjam);

    // Hanya praktikum yang selalu sehari; penelitian dan workshop memakai rentang.
    if (tujuan === "praktikum") {
        return pinjam;
    }

    return `${pinjam} - ${formatTanggal(tanggalRencanaKembali)}`;
}

// Kondisi pengembalian item (baik + rusak digabung)
export function kondisiView(item: PeminjamanDetail) {
    const baik = item.jumlah_kembali_baik ?? 0;
    const rusak = item.jumlah_kembali_rusak ?? 0;

    if (baik === 0 && rusak === 0) {
        return { baik: 0, rusak: 0, kosong: true };
    }

    return { baik, rusak, kosong: false };
}

// Status level header (pengajuan) — label ADMIN
export const peminjamanStatusLabels: Record<string, string> = {
    menunggu: "Menunggu Persetujuan",
    disetujui: "Siap Diambil",
    dipinjam: "Sedang Dipinjam",
    ditolak: "Ditolak",
    dibatalkan: "Dibatalkan",
    menunggu_pengembalian: "Menunggu Pengecekan",
    selesai: "Selesai",
    terlambat: "Terlambat",
};

// Status level item (per barang) — diselaraskan dengan label admin
export const detailStatusLabels: Record<string, string> = {
    menunggu: "Menunggu Penyerahan",
    dipinjam: "Sedang Dipinjam",
    dibatalkan: "Dibatalkan",
    menunggu_pengembalian: "Menunggu Pengecekan",
    selesai: "Selesai",
};

// Label status item — menyesuaikan status header:
// - ditolak: semua item ikut ditolak
// - menunggu (sebelum approve): Menunggu Verifikasi
// - menunggu (sudah approve, belum diserahkan): Menunggu Penyerahan
export function itemStatusLabel(status: string, headerStatus: string): string {
    if (headerStatus === "ditolak") {
        return "Ditolak";
    }

    if (headerStatus === "dibatalkan") {
        return "Dibatalkan";
    }

    if (status === "menunggu") {
        return headerStatus === "disetujui" ? "Menunggu Penyerahan" : "Menunggu Verifikasi";
    }

    return detailStatusLabels[status] ?? status;
}

// Warna status item — menyesuaikan status header (mis. ditolak)
export function itemStatusColor(status: string, headerStatus: string): string {
    if (headerStatus === "ditolak") {
        return statusColors["ditolak"];
    }

    if (headerStatus === "dibatalkan") {
        return statusColors["dibatalkan"];
    }

    return statusColors[status] ?? "";
}

// Label status header khusus tampilan mahasiswa — terpisah dari label admin.
// Parameter `terlambat` mengganti teks menjadi label khusus keterlambatan.
export function userStatusLabels(status: string, terlambat = false): string {
    if (terlambat && status === "dipinjam") {
        return "Terlambat, Segera Kembalikan";
    }

    switch (status) {
        case "menunggu":
            return "Menunggu Persetujuan";
        case "menunggu_pengembalian":
            return "Pengembalian Diproses";
        case "disetujui":
            return "Disetujui";
        case "dipinjam":
            return "Sedang Dipinjam";
        case "ditolak":
            return "Ditolak";
        case "dibatalkan":
            return "Dibatalkan";
        case "selesai":
            return "Selesai";
        default:
            return status;
    }
}

export const statusColors: Record<string, string> = {
    menunggu: "bg-amber-500/10 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400",
    disetujui: "bg-blue-500/10 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400",
    ditolak: "bg-red-500/10 text-red-600 dark:bg-red-500/15 dark:text-red-400",
    dibatalkan: "bg-slate-500/10 text-slate-600 dark:bg-slate-500/15 dark:text-slate-400",
    dipinjam: "bg-purple-500/10 text-purple-600 dark:bg-purple-500/15 dark:text-purple-400",
    menunggu_pengembalian: "bg-cyan-500/10 text-cyan-600 dark:bg-cyan-500/15 dark:text-cyan-400",
    selesai: "bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400",
    terlambat: "bg-red-500/10 text-red-600 dark:bg-red-500/15 dark:text-red-400",
};

/**
 * Tanggal hari ini (YYYY-MM-DD) pada zona Asia/Makassar.
 * en-CA menghasilkan format YYYY-MM-DD; hanya tanggal, tanpa jam.
 */
export function hariIniMakassar(): string {
    return new Intl.DateTimeFormat("en-CA", {
        timeZone: "Asia/Makassar",
        year: "numeric",
        month: "2-digit",
        day: "2-digit",
    }).format(new Date());
}

/**
 * Tanggal pinjam sudah lewat (sebelum hari ini).
 * Dipakai untuk memblokir approve dan menampilkan peringatan ubah tanggal.
 */
export function tanggalPinjamSudahLewat(
    p: Pick<Peminjaman, "tanggal_pinjam"> | null | undefined,
): boolean {
    if (!p?.tanggal_pinjam) {
        return false;
    }

    return p.tanggal_pinjam.slice(0, 10) < hariIniMakassar();
}

/**
 * Kondisi "Terlambat" (dihitung di frontend, bukan status DB):
 * hanya saat status = dipinjam DAN tanggal_rencana_kembali < hari ini.
 * Tanggal dibandingkan saja (tanpa jam) pada zona Asia/Makassar;
 * jatuh tempo hari ini belum dianggap terlambat.
 * menunggu_pengembalian sengaja TIDAK dihitung — keterlambatan bisa
 * disebabkan admin yang belum mengecek.
 */
export function isTerlambat(
    p: Pick<Peminjaman, "status" | "tanggal_rencana_kembali"> | null | undefined,
): boolean {
    if (!p || p.status !== "dipinjam" || !p.tanggal_rencana_kembali) {
        return false;
    }

    return p.tanggal_rencana_kembali.slice(0, 10) < hariIniMakassar();
}

// Ikon status header — satu sumber untuk semua halaman
export function peminjamanStatusIcon(status: string, headerStatus?: string) {
    if (headerStatus === "ditolak") return X;
    if (headerStatus === "dibatalkan") return Ban;

    switch (status) {
        case "menunggu":
        case "disetujui":
        case "menunggu_pengembalian":
            return Clock;
        case "ditolak":
            return X;
        case "dibatalkan":
            return Ban;
        case "dipinjam":
            return PackageCheck;
        case "selesai":
            return Check;
        case "terlambat":
            return AlertTriangle;
        default:
            return null;
    }
}
