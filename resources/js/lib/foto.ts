/** Batas ukuran foto unggahan (MB) — samakan dengan aturan validasi server. */
export const MAX_FOTO_MB = 5;

export const MAX_FOTO_BYTES = MAX_FOTO_MB * 1024 * 1024;

const TIPE_FOTO_VALID = ["image/jpeg", "image/png", "image/webp"];
const EKSTENSI_FOTO_VALID = /\.(jpe?g|png|webp)$/i;

/**
 * Pesan kesalahan bila file tidak memenuhi syarat, atau null bila valid.
 * Dipakai untuk menangkap file kebesaran/salah format sebelum dikirim server.
 */
export function validasiFoto(file: File): string | null {
    // Sebagian browser tidak mengisi file.type; pakai ekstensi sebagai cadangan.
    const tipeValid = TIPE_FOTO_VALID.includes(file.type);
    const ekstensiValid = EKSTENSI_FOTO_VALID.test(file.name);

    if (!tipeValid && !(file.type === "" && ekstensiValid)) {
        return "Foto harus berformat JPG, PNG, atau WEBP.";
    }

    if (file.size > MAX_FOTO_BYTES) {
        const ukuran = (file.size / (1024 * 1024)).toFixed(1);
        return `Ukuran foto maksimal ${MAX_FOTO_MB} MB (file Anda ${ukuran} MB).`;
    }

    return null;
}