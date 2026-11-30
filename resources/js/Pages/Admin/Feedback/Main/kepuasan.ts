/**
 * Ambang rata-rata kepuasan (skala 1–5) yang dianggap "perlu perhatian".
 * Dipakai badge di RekapKategori dan tone kartu "Kategori Terendah".
 */
export const RATA_PERLU_PERHATIAN = 3.5;

/** True bila rata-rata kategori berada di bawah ambang "perlu perhatian". */
export const perluPerhatian = (rata: number): boolean => rata < RATA_PERLU_PERHATIAN;
