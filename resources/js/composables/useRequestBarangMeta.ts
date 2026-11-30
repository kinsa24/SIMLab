// META REQUEST BARANG — SATU SUMBER LABEL & WARNA STATUS
// Mengikuti pola detailStatusLabels & statusColors di usePeminjaman.ts.
// Opsi kebutuhan & jenis TIDAK di-hardcode: dikirim backend sebagai props.

/** Ukuran maksimal foto barang (MB) — dipakai validasi klien & teks bantuan. */
export const MAX_FOTO_MB = 2;

/** Label status request (kunci mengikuti kolom `status` di database). */
export const requestStatusLabels: Record<string, string> = {
    menunggu: "Menunggu",
    disetujui: "Disetujui",
    ditolak: "Ditolak",
    tersedia: "Tersedia",
};

/** Warna badge status request (warna semantik yang sudah dipakai proyek). */
export const requestStatusColors: Record<string, string> = {
    menunggu: "bg-amber-500/10 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400",
    disetujui: "bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400",
    ditolak: "bg-red-500/10 text-red-600 dark:bg-red-500/15 dark:text-red-400",
    tersedia: "bg-sky-500/10 text-sky-600 dark:bg-sky-500/15 dark:text-sky-400",
};

/** Label status request; fallback ke nilai mentah bila status tak dikenal. */
export function requestStatusLabel(status?: string | null): string {
    if (!status) {
        return "-";
    }

    return requestStatusLabels[status] ?? status;
}
