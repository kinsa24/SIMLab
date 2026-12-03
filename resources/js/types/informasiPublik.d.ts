export type BeritaKategori = "berita" | "informasi";

export type BeritaStatus = "draf" | "terbit";

export interface BeritaPublik {
    id: number;
    judul: string;
    slug: string;
    kategori: BeritaKategori;
    ringkasan: string | null;
    url_sampul: string | null;
    tanggal_terbit: string | null;
}

export interface StrukturPublik {
    id: number;
    nama: string;
    jabatan: string;
    url_foto: string | null;
}

export type PengaturanMap = Record<string, string | null>;

export interface TentangPublik {
    judul: string | null;
    deskripsi: string | null;
    url_gambar: string | null;
}

export interface HeroFotoPublik {
    id: number;
    url: string | null;
    urutan: number;
}

export interface LabPublik {
    id: number;
    nama_lab: string;
    url_foto: string | null;
    deskripsi: string | null;
}

export interface LaboratoriumLandingAdmin {
    id: number;
    nama_lab: string;
    deskripsi: string | null;
    urutan: number;
    punya_foto: boolean;
    url_foto: string | null;
}

export interface PanduanPublik {
    id: number;
    judul: string;
    url_file: string | null;
    punya_file: boolean;
}

export interface FooterPublik {
    deskripsi: string | null;
    subjudul: string | null;
    alamat: string | null;
    kontak: string | null;
    telepon: string | null;
    website: string | null;
    maps: string | null;
    link_jtik: string | null;
    link_ft: string | null;
    link_unm: string | null;
    instagram: string | null;
    facebook: string | null;
    youtube: string | null;
}

export interface FilterAktifBerita {
    q: string;
    kategori: string;
}

// ── Halaman admin ──

export interface BeritaAdmin {
    id: number;
    judul: string;
    slug: string;
    kategori: BeritaKategori;
    ringkasan: string | null;
    isi: string;
    status: BeritaStatus;
    tanggal_terbit: string | null;
    punya_sampul: boolean;
    url_sampul: string | null;
}

export interface StrukturAdmin {
    id: number;
    nama: string;
    jabatan: string;
    urutan: number;
    punya_foto: boolean;
    url_foto: string | null;
}

export interface PanduanAdmin {
    id: number;
    judul: string;
    urutan: number;
    punya_file: boolean;
    file: string | null;
}
