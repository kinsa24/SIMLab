import { router } from "@inertiajs/vue3";

// ---------------------------------------------------------------------------
// Penjadwal realtime.
//
// Dua jenis pembaruan memakai mekanisme yang sama:
// 1. Reload ringan (partial) untuk halaman admin yang butuh data lengkap.
// 2. Pembaruan data langsung (stok & status peminjaman) tanpa request HTTP.
//
// Semua event yang datang dalam jendela 300 ms digabung sebelum diterapkan.
// Reload dibatasi maksimal sekali per MIN_INTERVAL_MS per tab. Saat tab tidak
// aktif (document.hidden), pembaruan ditunda dan diterapkan/dijalankan sekali
// ketika tab kembali terlihat, sehingga tidak ada perubahan yang hilang.
// ---------------------------------------------------------------------------

const MIN_INTERVAL_MS = 10_000;
const DEBOUNCE_MS = 300;

let timer: ReturnType<typeof setTimeout> | null = null;
let lastReloadAt = 0;
let pendingOnly = new Set<string>();
let pendingFullReload = false;
let pendingWhileHidden = false;
let visibilityTerpasang = false;

const halamanTersembunyi = (): boolean =>
    typeof document !== "undefined" && document.hidden;

function jadwalkan(): void {
    // Jangan menunda timer yang sudah berjalan: event baru cukup digabung ke
    // pending, sehingga banjir event tidak bisa menunda reload tanpa batas.
    if (timer) {
        return;
    }

    timer = setTimeout(jalankan, DEBOUNCE_MS);
}

function jalankan(): void {
    timer = null;

    // Tab di latar belakang: jangan membebani server, ingat event-nya saja.
    if (halamanTersembunyi()) {
        pendingWhileHidden = true;

        return;
    }

    const sisa = MIN_INTERVAL_MS - (Date.now() - lastReloadAt);

    if (sisa > 0) {
        timer = setTimeout(jalankan, sisa);

        return;
    }

    if (!pendingFullReload && pendingOnly.size === 0) {
        return;
    }

    // Partial reload hanya mengambil props yang benar-benar berubah.
    const only = pendingFullReload ? undefined : [...pendingOnly];

    pendingOnly = new Set();
    pendingFullReload = false;
    pendingWhileHidden = false;
    lastReloadAt = Date.now();

    router.reload(only ? { only } : {});
}

function gabungkan(only?: string[]): void {
    if (!only || only.length === 0) {
        pendingFullReload = true;

        return;
    }

    if (pendingFullReload) {
        return;
    }

    only.forEach((key) => pendingOnly.add(key));
}

function pasangPemantauVisibilitas(): void {
    if (visibilityTerpasang || typeof document === "undefined") {
        return;
    }

    visibilityTerpasang = true;

    document.addEventListener("visibilitychange", () => {
        if (document.hidden) {
            return;
        }

        if (pendingWhileHidden) {
            pendingWhileHidden = false;
            jadwalkan();
        }

        // Perubahan stok/status yang tertunda langsung diterapkan saat tab
        // kembali terlihat, tanpa menunggu jendela debounce berikutnya.
        if (dataMenungguTersembunyi) {
            terapkanPembaruanData();
        }
    });
}

/**
 * Minta reload realtime. Beberapa panggilan dalam jendela singkat digabung.
 * Tanpa `only`, reload seluruh props halaman (dipakai untuk data akun user,
 * yang bentuk props-nya berbeda-beda per halaman).
 */
export function scheduleRealtimeReload(only?: string[]): void {
    gabungkan(only);
    pasangPemantauVisibilitas();

    if (halamanTersembunyi()) {
        pendingWhileHidden = true;

        return;
    }

    jadwalkan();
}

// ---------------------------------------------------------------------------
// Pembaruan data langsung (tanpa HTTP): stok dan status peminjaman.
// ---------------------------------------------------------------------------

export interface StokUpdateItem {
    id: number;
    stok_tersedia: number;
    terpinjam: number;
    /** Unit yang sudah dialokasikan ke peminjaman disetujui tetapi belum diserahkan. */
    dipesan: number;
    /** Saldo alat bekas (hanya bermakna untuk alat; bahan selalu 0). */
    stok_bekas: number;
    /** Unit stok bekas yang sudah dialokasikan tetapi belum diserahkan. */
    dipesan_bekas: number;
}

export interface StatusPeminjamanUpdate {
    peminjaman_id: number;
    status: string;
}

type StokListener = (items: StokUpdateItem[]) => void;
type StatusPeminjamanListener = (update: StatusPeminjamanUpdate) => void;

const stokListeners = new Set<StokListener>();
const statusPeminjamanListeners = new Set<StatusPeminjamanListener>();

const pendingStok = new Map<number, StokUpdateItem>();
const pendingStatusPeminjaman = new Map<number, StatusPeminjamanUpdate>();

let dataTimer: ReturnType<typeof setTimeout> | null = null;
let dataMenungguTersembunyi = false;

function jadwalkanPembaruanData(): void {
    // Timer tidak di-reset agar event yang terus datang tidak menunda
    // penerapan selamanya. Semua event dalam jendela ini digabung di Map.
    if (dataTimer) {
        return;
    }

    dataTimer = setTimeout(() => {
        dataTimer = null;

        if (halamanTersembunyi()) {
            dataMenungguTersembunyi = true;

            return;
        }

        terapkanPembaruanData();
    }, DEBOUNCE_MS);
}

function terapkanPembaruanData(): void {
    if (dataTimer) {
        clearTimeout(dataTimer);
        dataTimer = null;
    }

    dataMenungguTersembunyi = false;

    const stok = [...pendingStok.values()];
    const status = [...pendingStatusPeminjaman.values()];

    pendingStok.clear();
    pendingStatusPeminjaman.clear();

    if (stok.length > 0) {
        stokListeners.forEach((listener) => listener(stok));
    }

    status.forEach((update) => {
        statusPeminjamanListeners.forEach((listener) => listener(update));
    });
}

/** Terima payload event `stok.updated` (array barang yang berubah). */
export function terimaStokRealtime(items: unknown): void {
    if (!Array.isArray(items)) {
        return;
    }

    let adaPerubahan = false;

    items.forEach((raw) => {
        if (!raw || typeof raw !== "object") {
            return;
        }

        const item = raw as Partial<StokUpdateItem>;
        const id = Number(item.id);

        if (!Number.isFinite(id) || id <= 0) {
            return;
        }

        pendingStok.set(id, {
            id,
            stok_tersedia: Number(item.stok_tersedia ?? 0),
            terpinjam: Number(item.terpinjam ?? 0),
            dipesan: Number(item.dipesan ?? 0),
            stok_bekas: Number(item.stok_bekas ?? 0),
            dipesan_bekas: Number(item.dipesan_bekas ?? 0),
        });
        adaPerubahan = true;
    });

    if (!adaPerubahan) {
        return;
    }

    pasangPemantauVisibilitas();

    if (halamanTersembunyi()) {
        dataMenungguTersembunyi = true;

        return;
    }

    jadwalkanPembaruanData();
}

/** Terima payload event `peminjaman.status.updated`. */
export function terimaStatusPeminjamanRealtime(update: unknown): void {
    if (!update || typeof update !== "object") {
        return;
    }

    const payload = update as Partial<StatusPeminjamanUpdate>;
    const peminjamanId = Number(payload.peminjaman_id);

    if (
        !Number.isFinite(peminjamanId) ||
        peminjamanId <= 0 ||
        typeof payload.status !== "string"
    ) {
        return;
    }

    pendingStatusPeminjaman.set(peminjamanId, {
        peminjaman_id: peminjamanId,
        status: payload.status,
    });

    pasangPemantauVisibilitas();

    if (halamanTersembunyi()) {
        dataMenungguTersembunyi = true;

        return;
    }

    jadwalkanPembaruanData();
}

/** Daftarkan listener stok. Kembalikan fungsi untuk berhenti mendengarkan. */
export function onRealtimeStok(listener: StokListener): () => void {
    stokListeners.add(listener);

    return () => {
        stokListeners.delete(listener);
    };
}

/** Daftarkan listener status peminjaman. Kembalikan fungsi pembersih. */
export function onRealtimeStatusPeminjaman(
    listener: StatusPeminjamanListener,
): () => void {
    statusPeminjamanListeners.add(listener);

    return () => {
        statusPeminjamanListeners.delete(listener);
    };
}

// ---------------------------------------------------------------------------
// Props yang perlu disegarkan saat event transaksi/inventaris masuk.
// Hanya halaman baca yang terdaftar; halaman formulir sengaja tidak ikut agar
// isian yang sedang diketik admin tidak terganggu. Halaman di luar daftar ini
// tidak melakukan reload apa pun saat ada transaksi.
//
// `/admin/data-alat-bahan` sengaja tidak ada di daftar: angka stok di halaman
// itu diperbarui langsung dari event `stok.updated`, tanpa reload.
// ---------------------------------------------------------------------------

interface PetaProps {
    cocok: (path: string) => boolean;
    props: string[];
}

const PETA_PROPS_TRANSAKSI: PetaProps[] = [
    {
        cocok: (path) => path === stafPath("/admin/dashboard"),
        props: ["pengajuan", "pengadaan", "alatBahan", "aktivitas", "loans", "grafik"],
    },
    {
        cocok: (path) => path === stafPath("/admin/peminjaman"),
        props: ["peminjamans", "peminjamanMeta"],
    },
    {
        cocok: (path) => path === stafPath("/admin/peminjaman/riwayat"),
        props: ["riwayats", "riwayatMeta"],
    },
    {
        cocok: (path) => path === stafPath("/admin/pengembalian"),
        props: ["pengembalians", "pengembalianMeta"],
    },
    {
        cocok: (path) => path === stafPath("/admin/request-barang"),
        props: ["requests", "requestMeta", "jumlahMenunggu"],
    },
];

/** Kembalikan daftar props untuk path admin, atau null bila halaman diabaikan. */
export function propsTransaksiUntukHalaman(path: string): string[] | null {
    const bersih = path.replace(/\/+$/, "") || "/";

    return PETA_PROPS_TRANSAKSI.find((peta) => peta.cocok(bersih))?.props ?? null;
}
