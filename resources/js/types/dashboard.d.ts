import type { Peminjaman } from "./models";

/** Peminjaman yang menunggu konfirmasi pengembalian atau sudah terlambat */
export interface DashboardActionableLoan {
    id: number;
    nama: string;
    identifier: string;
    barang: string[];
    tanggal_pinjam: string;
    tanggal_rencana_kembali: string;
    status: Peminjaman["status"];
    terlambat_hari: number;
    aksi_url: string;
    aksi_label: string;
}

/** Ringkas pengajuan terbaru untuk kartu progress dashboard mahasiswa */
export interface PengajuanDashboard {
    id: number;
    status: Peminjaman["status"];
    jumlah_barang: number;
}

export interface SuratBebasLab {
    token: string;
    tanggal_terbit: string;
}

export interface PinjamanBelumKembali {
    id: number;
    peminjaman_id: number;
    nama_barang: string;
    nama_lab: string;
    tanggal_pinjam: string;
    status: string;
}

export type BebasLabPageState = "idle" | "checking" | "clean" | "not_eligible" | "done";

export interface StokMenipisItem {
    id: number;
    nama_barang: string;
    /** Stok total = baru + bekas. */
    stok: number;
    /** nama_satuan */
    satuan: string;
    /** nama_lab */
    laboratorium: string;
}

export interface StokMenipis {
    total_barang: number;
    habis: number;
    menipis: number;
    /** habis + menipis */
    jumlah: number;
    /** jumlah / total_barang * 100, dibulatkan; 0 jika total_barang = 0 */
    persen: number;
    items: StokMenipisItem[];
}

export interface PengajuanBulanIni {
    /** pengajuan dengan tanggal_pinjam pada bulan berjalan (tanpa ditolak/menunggu/dibatalkan) */
    jumlah: number;
    /** pengajuan pada bulan sebelumnya */
    bulan_lalu: number;
    /** (jumlah - bulan_lalu) / bulan_lalu * 100 dibulatkan; null jika bulan_lalu = 0 */
    persen: number | null;
    /** jumlah pengajuan per bulan, 6 bulan terlama hingga bulan berjalan */
    tren: number[];
}

/** Kartu "Pengajuan Peminjaman" di dashboard admin */
export interface PengajuanMenunggu {
    /** pengajuan peminjaman yang masih menunggu persetujuan admin */
    menunggu: number;
}

/** Kartu "Pinjaman aktif" di dashboard admin */
export interface PinjamanAktifRingkas {
    /** jumlah pengajuan yang barangnya masih di luar (dipinjam + menunggu_pengembalian) */
    pengajuan: number;
}

/** Kartu "Total Users" di dashboard admin (kumulatif, bukan per bulan) */
export interface PenggunaRingkas {
    /** dosen aktif + mahasiswa aktif (laboran & admin tidak dihitung) */
    total: number;
}

/** Metadata paginator Laravel (LengthAwarePaginator::only(...)) */
export interface PaginatorMeta {
    current_page: number;
    last_page: number;
    total: number;
    per_page: number;
}

/** Satu baris panel "Aktivitas Peminjaman" di dashboard admin */
export interface AktivitasPeminjaman {
    id: number;
    /** nama lengkap peminjam */
    nama: string;
    identifier: string;
    /** tahap terakhir pengajuan */
    tahap: "mengajukan" | "meminjam" | "pengembalian" | "selesai";
    /** nama barang pertama pada pengajuan */
    barang_pertama: string;
    /** jumlah barang selain yang pertama (0 bila hanya satu) */
    barang_lain: number;
    /** semua nama barang, untuk tooltip */
    semua_barang: string[];
    /** teks waktu relatif Bahasa Indonesia, contoh "5 menit lalu", "Kemarin" */
    waktu: string;
    /** tujuan pinjaman; null bila tidak ada */
    tujuan: "praktikum" | "penelitian" | "workshop" | null;
}

/** Satu bulan pada grafik peminjaman dashboard admin */
export interface GrafikBulanPeminjaman {
    tahun: number;
    /** 1 sampai 12 */
    bulan: number;
    /** jumlah pengajuan unik yang punya item diserahkan di bulan ini */
    pinjam: number;
    /** jumlah pengajuan unik yang punya item dikembalikan di bulan ini */
    kembali: number;
}

/** Data grafik peminjaman dashboard admin (semua tahun; filter di frontend) */
export interface GrafikPeminjaman {
    /** berurut kronologis dari paling lama; hanya bulan yang punya data */
    bulan: GrafikBulanPeminjaman[];
    /** tahun yang punya data, urut terbaru ke terlama */
    tahun: number[];
}

/** Satu sel kubus distribusi feedback: jumlah untuk (tahun, kategori, rating) tertentu */
export interface GrafikFeedbackSel {
    tahun: number;
    kategori_id: number;
    /** tingkat kepuasan 1 sampai 5 */
    rating: number;
    jumlah: number;
}

/** Kategori layanan untuk opsi filter grafik feedback */
export interface GrafikFeedbackKategori {
    id: number;
    nama: string;
}

/**
 * Data grafik donut feedback dashboard admin. `sel` adalah kubus renggang
 * (sparse cube); frontend menjumlahkan rating 1–5 sendiri sesuai filter
 * tahun + kategori yang dipilih.
 */
export interface GrafikFeedback {
    /** tahun yang punya feedback, urut terbaru ke terlama */
    tahun: number[];
    /** semua kategori layanan, urut nama */
    kategori: GrafikFeedbackKategori[];
    /** hanya kombinasi (tahun, kategori, rating) yang punya feedback */
    sel: GrafikFeedbackSel[];
}

/** Opsi rating feedback (label dari backend, tidak di-hardcode di Vue) */
export interface FeedbackRatingOption {
    value: number;
    label: string;
}
