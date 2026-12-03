// Definisi tab halaman Kelola Landing Page. Dipakai bersama oleh halaman
// induk (toggle tab) dan TabNav. `path` sengaja tanpa prefix area agar bisa
// diubah per peran lewat stafPath().
export type TabKey = "pengaturan" | "tentang" | "berita" | "laboratorium" | "struktur" | "panduan";

export interface TabDef {
    key: TabKey;
    label: string;
    /** Path area staf (prefix /admin dinormalkan oleh stafPath). */
    path: string;
}

export const TABS: TabDef[] = [
    { key: "pengaturan", label: "Hero, Layanan, & Footer", path: "/admin/informasi-publik/pengaturan" },
    { key: "tentang", label: "Tentang", path: "/admin/informasi-publik/tentang" },
    { key: "berita", label: "Berita", path: "/admin/informasi-publik/berita" },
    { key: "laboratorium", label: "Laboratorium", path: "/admin/informasi-publik/laboratorium" },
    { key: "struktur", label: "Struktur Organisasi", path: "/admin/informasi-publik/struktur-organisasi" },
    { key: "panduan", label: "Panduan", path: "/admin/informasi-publik/panduan" },
];

/** Judul dokumen (tab browser) tiap tab. */
export const JUDUL_TAB: Record<TabKey, string> = {
    pengaturan: "Informasi Publik - Hero & Footer",
    tentang: "Informasi Publik - Tentang",
    berita: "Informasi Publik - Berita",
    laboratorium: "Informasi Publik - Laboratorium",
    struktur: "Informasi Publik - Struktur Organisasi",
    panduan: "Informasi Publik - Panduan",
};
