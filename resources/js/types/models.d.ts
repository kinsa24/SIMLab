export interface Kategori {
    id: number;
    nama_kategori: string;
    kode_prefix: string;
    barangs_count?: number;
}

export interface FaqKategori {
    id: number;
    nama: string;
    faqs_count?: number;
}

export interface Faq {
    id: number;
    faq_kategori_id: number;
    pertanyaan: string;
    jawaban: string;
    is_aktif: boolean;
    kategori?: FaqKategori | null;
}

export interface FaqPublicKategori {
    id: number;
    nama: string;
    faqs: {
        id: number;
        pertanyaan: string;
        jawaban: string;
    }[];
}

export interface JenisBarang {
    id: number;
    nama_jenis: string;
    wajib_dikembalikan: boolean;
}

export interface Satuan {
    id: number;
    nama_satuan: string;
}

export interface Laboratorium {
    id: number;
    nama_lab: string;
    foto?: string | null;
    deskripsi?: string | null;
    url_foto?: string | null;
}

export interface Inventaris {
    id: number;
    kode_barang: string | null;
    nup: string | null;
    nama_barang: string;
    merk_tipe: string | null;
    tahun_perolehan: number;
    jumlah: number;
    laboratorium_id: number;
    kondisi: "B" | "RR" | "RB";
    foto?: string | null;
    keterangan?: string | null;
    url_foto?: string | null;
    laboratorium?: Laboratorium | null;
}

export interface PenandatanganSlot {
    tipe: string;
    label: string;
    memakai_alamat: boolean;
    nama: string | null;
    nip: string | null;
    jabatan: string | null;
    alamat: string | null;
}

export interface JenisSuratPenandatangan {
    value: string;
    label: string;
    catatan: string | null;
    slots: PenandatanganSlot[];
}

export interface Barang {
    id: number;
    kode_barang: string;
    token: string;
    nama_barang: string;
    nama_normal?: string | null;
    stok: number;
    /** Saldo alat bekas; null untuk bahan habis pakai. */
    stok_bekas?: number | null;
    jenis_id: number;
    kategori_id: number;
    satuan_id: number;
    laboratorium_id: number;
    spesifikasi: string | null;
    gambar?: string | null;
    url_gambar?: string | null;
    jenis: JenisBarang;
    kategori: Kategori;
    satuan: Satuan;
    laboratorium: Laboratorium;
}

export interface BarangMasuk {
    id: number;
    pengadaan_id: number;
    barang_id: number;
    jumlah: number;
    keterangan: string | null;
    barang: Barang;
}

/** Saldo alat bekas per barang dan laboratorium. */
export interface StokBekas {
    id: number;
    barang_id: number;
    laboratorium_id: number;
    jumlah: number;
    barang?: Barang;
    laboratorium?: Laboratorium;
}

/**
 * Request barang yang belum ada di katalog. Privat: pengaju hanya melihat
 * miliknya sendiri, admin melihat semua.
 */
export interface RequestBarang {
    id: number;
    user_id: number;
    jenis_id: number;
    nama_barang: string;
    nama_normal?: string;
    spesifikasi: string | null;
    jumlah: number;
    kebutuhan: "praktikum" | "penelitian" | "workshop";
    mata_kuliah: string | null;
    keterangan: string | null;
    foto: string | null;
    status: "menunggu" | "disetujui" | "ditolak" | "tersedia";
    catatan_admin: string | null;
    diputuskan_oleh: number | null;
    diputuskan_pada: string | null;
    created_at: string;
    jenis?: JenisBarang;
    user?: User;
    /** Admin yang memutuskan (relasi pemutus()). */
    pemutus?: { id: number; nama_lengkap: string } | null;
}

export interface Pengadaan {
    id: number;
    tanggal: string;
    periode: string;
    sumber: string | null;
    status: "draft" | "selesai";
    nomor_bast: string | null;
    bast_generated_at: string | null;
    admin_id: number;
    jumlah_item: number;
    jumlah_kuantitas: number;
    barang_masuks?: BarangMasuk[];
    admin?: { id: number; nama_lengkap: string };
}

export interface FeedbackKategori {
    id: number;
    nama: string;
    feedbacks_count?: number;
    pertanyaans_count?: number;
    pertanyaans?: FeedbackPertanyaan[];
}

/** Pertanyaan penilaian milik satu kategori layanan feedback. */
export interface FeedbackPertanyaan {
    id: number;
    feedback_kategori_id: number;
    pertanyaan: string;
    /** Jumlah jawaban yang sudah masuk untuk pertanyaan ini (opsional). */
    jawaban_count?: number;
}

/** Satu jawaban pertanyaan pada satu kiriman feedback (skala 1–5). */
export interface FeedbackJawaban {
    id: number;
    /** Salinan teks pertanyaan saat dijawab. */
    pertanyaan: string;
    nilai: number;
}

export interface Feedback {
    id: number;
    user_id: number;
    feedback_kategori_id: number;
    masukan: string | null;
    /** Rata-rata nilai jawaban (dihitung backend untuk tampilan admin). */
    rata?: number | null;
    created_at: string;
    kategori?: FeedbackKategori | null;
    user?: User | null;
    jawaban?: FeedbackJawaban[];
}

/** Angka ringkasan (4 kartu) pada tab Feedback admin. */
export interface FeedbackStatistik {
    total: number;
    /** Rata-rata seluruh rating; null bila belum ada feedback. */
    rata: number | null;
    /** Jumlah feedback dengan rating 4–5. */
    puas: number;
    puas_persen: number;
    kategori_terendah: { nama: string; rata: number } | null;
}

/** Satu baris rekap kepuasan per kategori (urut terendah → tertinggi). */
export interface FeedbackRekap {
    id: number;
    nama: string;
    rata: number;
    jumlah: number;
}

export interface Peminjaman {
    id: number;
    user_id: number;
    tujuan: "praktikum" | "penelitian" | "workshop";
    tanggal_pinjam: string;
    tanggal_rencana_kembali: string;
    tanggal_pengembalian: string | null;
    catatan: string | null;
    file_pendukung: string | null;
    status: "menunggu" | "disetujui" | "dipinjam" | "ditolak" | "dibatalkan" | "menunggu_pengembalian" | "selesai";
    catatan_penolakan: string | null;
    catatan_pembatalan?: string | null;
    admin_id: number | null;
    created_at: string;
    jumlah_item: number;
    jumlah_selesai?: number;
    jumlah_dipinjam?: number;
    jumlah_menunggu_kembali?: number;
    user?: {
        id: number;
        nama_lengkap: string;
        identifier: string;
        role: "mahasiswa" | "dosen";
        email?: string | null;
        no_hp?: string | null;
        alamat?: string | null;
        foto_profil?: string | null;
    };
    admin?: { id: number; nama_lengkap: string } | null;
    details?: PeminjamanDetail[];
}

export interface PeminjamanDetail {
    id: number;
    peminjaman_id: number;
    barang_id: number;
    jumlah: number;
    jumlah_dari_stok_sistem: number;
    jumlah_dari_stok_bekas: number;
    status: "menunggu" | "dipinjam" | "dibatalkan" | "menunggu_pengembalian" | "selesai";
    tanggal_serah: string | null;
    tanggal_kembali: string | null;
    kondisi_kembali: "baik" | "rusak" | "hilang" | null;
    catatan_kembali: string | null;
    jumlah_kembali_baik: number;
    jumlah_kembali_rusak: number;
    barang?: Barang;
}

export interface StokOpnameKegiatan {
    id: number;
    nama: string;
    sumber: string | null;
    periode: string | null;
    tanggal: string;
    admin_id: number | null;
    created_at?: string;
    jumlah_lab: number;
    jumlah_selesai: number;
    /** Sasaran laboratorium (yang punya barang) pada saat data diambil. */
    total_lab?: number;
    /** Status tersimpan: selesai saat semua lab sasaran sudah difinalisasi. */
    status: "berjalan" | "selesai";
    /** Waktu laporan dibekukan (null bila belum terkunci). */
    finalized_at?: string | null;
    /** Baris laporan beku saat status selesai. */
    laporan_snapshot?: Array<Record<string, unknown>> | null;
}

export interface StokOpname {
    id: number;
    kegiatan_id: number | null;
    tanggal_opname: string;
    status: "berjalan" | "selesai";
    laboratorium_id: number | null;
    admin_id: number | null;
    created_at: string;
    jumlah_barang: number;
    sesuai: number;
    kurang: number;
    lebih: number;
    items?: StokOpnameItem[];
    admin?: { id: number; nama_lengkap: string } | null;
    laboratorium?: { id: number; nama_lab: string } | null;
    kegiatan?: StokOpnameKegiatan | null;
}

export interface StokOpnameItem {
    id: number;
    stok_opname_id: number;
    barang_id: number;
    stok_sistem: number;
    terpinjam: number;
    stok_fisik: number;
    stok_bekas_sistem: number | null;
    stok_bekas_fisik: number | null;
    selisih_bekas: number | null;
    keterangan?: string | null;
    keterangan_bekas?: string | null;
    barang?: Barang;
}

export interface FilterOption {
    id: number;
    label: string;
    count?: number;
}

export interface FilterGroup {
    key: string;
    title: string;
    options: FilterOption[];
}

export interface User {
    id: number;
    role: "mahasiswa" | "dosen" | "laboran";
    identifier: string;
    nama_lengkap: string;
    /** Username login — hanya ada pada akun laboran. */
    username?: string | null;
    /** Kolom khusus mahasiswa: tidak ada pada akun dosen. */
    prodi?: string | null;
    email: string | null;
    /** Kolom khusus mahasiswa: tidak ada pada akun dosen. */
    no_hp?: string | null;
    /** Kolom khusus mahasiswa: tidak ada pada akun dosen. */
    alamat?: string | null;
    foto_profil: string | null;
    is_active: boolean;
    /** Ada pada halaman admin mahasiswa: true = sudah generate surat bebas lab */
    surat_bebas_lab_exists?: boolean;
}

export interface UserProfil {
    nama_lengkap: string;
    identifier: string;
    alamat?: string | null;
    no_hp?: string | null;
}

/** Satu baris jejak audit yang ditampilkan di modal admin. */
export interface AuditEntri {
    nama: string;
    role: "admin" | "laboran";
    /** Label peran siap tampil: "Admin" / "Laboran". */
    role_label: string;
    keterangan: string | null;
    waktu: string | null;
}

/** Jejak audit ringkas sebuah baris: editor terakhir + verifikator terakhir. */
export interface AuditRingkas {
    ubah: AuditEntri | null;
    verifikasi: AuditEntri | null;
}

export * from "./dashboard";
