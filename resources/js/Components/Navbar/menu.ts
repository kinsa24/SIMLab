// Tinggi navbar landing: h-20 (80px) + border bawah (1px). Dipakai untuk
// scroll-margin section, min-height section, dan offset scroll spy.
export const TINGGI_NAVBAR = 81;

// Daftar section landing beserta labelnya. Dipakai navbar publik (desktop & mobile).
export const SECTION_IDS = ["beranda", "tentang", "struktur-organisasi", "berita", "laboratorium", "layanan"];

export const LABELS: Record<string, string> = {
    beranda: "Beranda",
    tentang: "Tentang",
    "struktur-organisasi": "Struktur",
    berita: "Berita & Informasi",
    laboratorium: "Laboratorium",
    layanan: "Layanan",
};

/**
 * Tautan menu section.
 * Di landing: "#id". Di halaman lain: "/#id" agar kembali ke landing dulu.
 */
export function hrefSection(diLanding: boolean, id: string): string {
    return diLanding ? `#${id}` : `/#${id}`;
}
