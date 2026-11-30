import { usePage } from "@inertiajs/vue3";

// URL area staf (admin & laboran).
//
// Area admin memakai prefix URL /admin, area laboran /laboran. Halaman dan
// nama route keduanya sama; yang membedakan hanya prefix. Helper ini dipakai
// agar tautan/permintaan dari halaman bersama otomatis mengarah ke area yang
// sesuai dengan peran yang sedang login.

interface AuthPage {
    user?: { role?: string } | null;
}

/** Prefix URL area staf sesuai peran: admin -> "/admin", laboran -> "/laboran". */
export function stafPrefix(): string {
    const auth = usePage().props.auth as AuthPage | undefined;

    return auth?.user?.role === "laboran" ? "/laboran" : "/admin";
}

/**
 * URL area staf dari sebuah path.
 *
 * Path boleh polos (`/peminjaman`) atau masih ber-prefix lama
 * (`/admin/peminjaman`, mis. pada data menu). Prefix `/admin` dinormalkan
 * lebih dulu, lalu diganti sesuai peran yang login.
 */
export function stafPath(path: string): string {
    const bersih = path.replace(/^\/admin(?=\/|$)/, "");

    return stafPrefix() + bersih;
}
