export const MAX_DIGIT_HP = 15;

/** Deteksi nomor internasional Indonesia: "+62…" atau "62…" (bukan "0…"). */
export function isInternasional(digits: string): boolean {
    return digits.startsWith("62") && digits.length > 2;
}

/** Digit mentah dari input apa pun (buang semua non-angka). */
export function ekstrakDigit(raw: string): string {
    return raw.replace(/\D/g, "");
}

/**
 * Format tampilan nomor HP:
 * - Internasional ("62…"): prefiks "+62" dipertahankan, sisanya grup 3-4-4
 *   → "+62 863-1111-1111"
 * - Lokal ("0…" / lainnya): grup 4-4-4 → "0811-1111-1111"
 * Digit lebih dari MAX_DIGHP dibuang.
 */
export function formatNoHp(digits: string): string {
    const bersih = digits.replace(/\D/g, "").slice(0, MAX_DIGIT_HP);

    if (isInternasional(bersih)) {
        const sisa = bersih.slice(2);
        const grup = sisa.match(/.{1,3}/g) ?? [];
        const [pertama, ...sisanya] = grup;
        const ekor = sisanya.join("-");
        return `+62 ${pertama}${ekor ? `-${ekor}` : ""}`;
    }

    return (bersih.match(/.{1,4}/g) ?? []).join("-");
}

/**
 * Normalisasi saat mengetik/menempel — pertahankan format internasional:
 * - "+62812…", "62812…" tetap diawali "62" (TIDAK diubah ke "0")
 * - digit lain dibuang, maksimum MAX_DIGIT_HP
 */
export function normalisasiNoHp(raw: string): string {
    let digits = ekstrakDigit(raw);
    return digits.slice(0, MAX_DIGIT_HP);
}
