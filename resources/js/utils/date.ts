// SATU SUMBER FORMAT TANGGAL ("5 Sep 2026", "5 Sep 2026, 13.47", dsb.)

/** Zona waktu tampilan sistem (WITA). */
export const ZONA_WAKTU = "Asia/Makassar";

function parseLocalDate(tanggal: string): Date | null {
    const [y, m, d] = tanggal.slice(0, 10).split("-").map(Number);

    if (!y || !m || !d) {
        return null;
    }

    return new Date(y, m - 1, d);
}

/**
 * Ubah berbagai bentuk tanggal dari server menjadi Date.
 * - `YYYY-MM-DD` → dianggap tengah malam WITA
 * - `YYYY-MM-DD HH:mm[:ss]` → dianggap waktu WITA (server menyimpan waktu lokal)
 * - ISO dengan zona (`...Z` / `+08:00`) → diparse apa adanya
 */
function parseTanggal(value: string): Date | null {
    const teks = value.trim();
    if (!teks) return null;

    if (/^\d{4}-\d{2}-\d{2}$/.test(teks)) {
        return new Date(`${teks}T00:00:00+08:00`);
    }

    const naive = teks.match(/^(\d{4}-\d{2}-\d{2})[ T](\d{2}:\d{2})(:\d{2})?$/);
    if (naive) {
        return new Date(`${naive[1]}T${naive[2]}${naive[3] ?? ":00"}+08:00`);
    }

    const date = new Date(teks);
    return Number.isNaN(date.getTime()) ? null : date;
}

function bagian(date: Date, options: Intl.DateTimeFormatOptions): Record<string, string> {
    const hasil: Record<string, string> = {};

    for (const part of new Intl.DateTimeFormat("en-CA", {
        timeZone: ZONA_WAKTU,
        ...options,
    }).formatToParts(date)) {
        if (part.type !== "literal") hasil[part.type] = part.value;
    }

    return hasil;
}

/** `true` bila waktu menunjukkan tepat 00.00 (data lama yang hanya punya tanggal). */
function tengahMalam(date: Date): boolean {
    const { hour, minute } = bagian(date, {
        hour: "2-digit",
        minute: "2-digit",
        hour12: false,
    });

    return hour === "00" && minute === "00";
}

/** "21 Nov 2026" (WITA) — format tanggal ringkas yang dipakai seluruh aplikasi. */
function tanggalRingkas(date: Date): string {
    return new Intl.DateTimeFormat("id-ID", {
        timeZone: ZONA_WAKTU,
        day: "numeric",
        month: "short",
        year: "numeric",
    }).format(date);
}

// "2026-09-05" -> "5 Sep 2026"
export function formatTanggal(
    tanggal: string | null | undefined,
): string {
    if (tanggal == null) return "-";

    const date = parseLocalDate(tanggal);

    if (!date) {
        return tanggal;
    }

    return date.toLocaleDateString("id-ID", {
        day: "numeric",
        month: "short",
        year: "numeric",
    });
}

/**
 * Tanggal + jam (WITA): "21 Nov 2026, 13.47".
 * Data lama yang jamnya masih 00.00 ditampilkan tanggal saja.
 */
export function formatTanggalWaktu(value: string | null | undefined): string {
    if (value == null) return "-";

    const date = parseTanggal(value);
    if (!date) return value;

    if (tengahMalam(date)) {
        return tanggalRingkas(date);
    }

    const { hour, minute } = bagian(date, {
        hour: "2-digit",
        minute: "2-digit",
        hour12: false,
    });

    return `${tanggalRingkas(date)}, ${hour}.${minute}`;
}

/**
 * Tanggal panjang (WITA): "11 November 2026".
 * Tanpa jam — untuk tampilan editorial yang hanya butuh tanggal.
 */
export function formatTanggalPanjang(value: string | null | undefined): string {
    if (value == null) return "-";

    const date = parseTanggal(value);
    if (!date) return value;

    return new Intl.DateTimeFormat("id-ID", {
        timeZone: ZONA_WAKTU,
        day: "numeric",
        month: "long",
        year: "numeric",
    }).format(date);
}

/**
 * Tanggal + jam panjang (WITA): "25 November 2026, 14.30 WITA".
 * Dipakai label jejak audit di modal admin.
 */
export function formatTanggalWaktuPanjang(value: string | null | undefined): string {
    if (value == null) return "-";

    const date = parseTanggal(value);
    if (!date) return value;

    const { hour, minute } = bagian(date, {
        hour: "2-digit",
        minute: "2-digit",
        hour12: false,
    });

    const tanggal = new Intl.DateTimeFormat("id-ID", {
        timeZone: ZONA_WAKTU,
        day: "numeric",
        month: "long",
        year: "numeric",
    }).format(date);

    return `${tanggal}, ${hour}.${minute} WITA`;
}

/** Nilai untuk input `datetime-local`: "YYYY-MM-DDTHH:mm" (WITA). */
export function toDatetimeLocal(value: string | Date | null | undefined): string {
    if (value == null) return "";

    const date = value instanceof Date ? value : parseTanggal(value);
    if (!date) return "";

    const { year, month, day, hour, minute } = bagian(date, {
        year: "numeric",
        month: "2-digit",
        day: "2-digit",
        hour: "2-digit",
        minute: "2-digit",
        hour12: false,
    });

    return `${year}-${month}-${day}T${hour}:${minute}`;
}

/** Bagian tanggal saja (WITA) untuk URL: "YYYY-MM-DD". */
export function tanggalSaja(value: string | Date | null | undefined): string {
    if (value == null) return "";

    const date = value instanceof Date ? value : parseTanggal(value);
    if (!date) return "";

    const { year, month, day } = bagian(date, {
        year: "numeric",
        month: "2-digit",
        day: "2-digit",
    });

    return `${year}-${month}-${day}`;
}
