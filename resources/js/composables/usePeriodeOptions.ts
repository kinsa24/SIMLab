export interface PeriodeOption {
    id: string;
    label: string;
}

/**
 * Konversi tanggal (YYYY-MM-DD) menjadi label periode akademik.
 * Ganjil = Agustus–Januari, Genap = Februari–Juli; tahun ajaran mulai Agustus.
 * Contoh: "2026-10-07" → "Ganjil 2026/2027", "2026-03-15" → "Genap 2025/2026".
 */
export function periodeDariTanggal(tanggal?: string | null): string {
    if (!tanggal) return "-";

    const [tahunStr, bulanStr] = tanggal.split("-");
    const tahun = Number(tahunStr);
    const bulan = Number(bulanStr);
    if (!tahun || !bulan) return "-";

    const isGanjil = bulan >= 8 || bulan <= 1;
    const tahunAjaran = bulan >= 8 ? tahun : tahun - 1;

    return `${isGanjil ? "Ganjil" : "Genap"} ${tahunAjaran}/${tahunAjaran + 1}`;
}

export function generatePeriodeOptions(yearsBack = 2): PeriodeOption[] {
    const currentYear = new Date().getFullYear();
    const options: PeriodeOption[] = [];

    for (let ay = currentYear + 1; ay >= currentYear - yearsBack; ay--) {
        const label = `${ay}/${ay + 1}`;
        options.push({ id: `Ganjil ${label}`, label: `Ganjil ${label}` });
        options.push({ id: `Genap ${label}`, label: `Genap ${label}` });
    }

    return options;
}
