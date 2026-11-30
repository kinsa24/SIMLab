import type { StokOpname, StokOpnameKegiatan } from "@/types/models";

export interface StatusInfo {
    label: string;
    color: string;
}

export function statusInfo(selisih: number): StatusInfo {
    if (selisih < 0) {
        return {
            label: "Tidak Sesuai",
            color: "bg-red-500/10 text-red-600 dark:bg-red-500/15 dark:text-red-400",
        };
    }

    if (selisih > 0) {
        return {
            label: "Lebih",
            color: "bg-blue-500/10 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400",
        };
    }

    return {
        label: "Sesuai",
        color: "bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400",
    };
}

// Badge status ringkasan untuk halaman utama (riwayat).
// Label diseragamkan dengan menu Pengadaan: Draft (berjalan) / Selesai.
export function opnameStatusInfo(opname: StokOpname): StatusInfo {
    if (opname.status === "berjalan") {
        return {
            label: "Draft",
            color: "bg-amber-500/10 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400",
        };
    }

    return {
        label: "Selesai",
        color: "bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400",
    };
}

// Badge status ringkas kegiatan di halaman utama Stok Opname.
// "Selesai" bila seluruh laboratorium sasaran sudah difinalisasi.
export function kegiatanStatusInfo(kegiatan: StokOpnameKegiatan): StatusInfo {
    if (kegiatan.status === "selesai") {
        return {
            label: "Selesai",
            color: "bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400",
        };
    }

    return {
        label: "Berjalan",
        color: "bg-amber-500/10 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400",
    };
}

/**
 * Status laporan opname per sumber + periode.
 * `final` = semua lab selesai dan baris laporan sudah dibekukan (Sisa tidak
 * lagi realtime). `gabungan` = pilihan "Semua sumber" yang tidak punya satu
 * kegiatan tunggal untuk dikunci.
 */
export type LaporanOpnameStatus =
    | "final"
    | "berjalan"
    | "belum_opname"
    | "gabungan";

export function laporanStatusInfo(status: LaporanOpnameStatus): StatusInfo {
    switch (status) {
        case "final":
            return {
                label: "Terkunci",
                color: "bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400",
            };

        case "berjalan":
            return {
                label: "Berjalan",
                color: "bg-amber-500/10 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400",
            };

        case "belum_opname":
            return {
                label: "Belum opname",
                color: "bg-gray-500/10 text-gray-600 dark:bg-gray-500/15 dark:text-gray-400",
            };

        default:
            return {
                label: "Semua sumber",
                color: "bg-sky-500/10 text-sky-600 dark:bg-sky-500/15 dark:text-sky-400",
            };
    }
}
