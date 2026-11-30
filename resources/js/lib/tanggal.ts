import { formatTanggalPanjang } from "@/utils/date";

/** Format ISO (datetime string) menjadi tanggal panjang Indonesia (tanpa jam). */
export function formatTanggal(iso: string | null | undefined): string {
    if (!iso) {
        return "";
    }

    return formatTanggalPanjang(iso);
}

/** Label kategori berita (huruf besar di awal). */
export function labelKategori(kategori: string): string {
    return kategori.charAt(0).toUpperCase() + kategori.slice(1);
}
