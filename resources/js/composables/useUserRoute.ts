import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";

interface AuthUser {
    role?: string;
}

type UserRoutePrefix = "mahasiswa" | "dosen";

/**
 * Helper URL halaman user sesuai role yang sedang login.
 * Mahasiswa memakai prefix /mahasiswa, dosen memakai /dosen.
 */
export function useUserRoute() {
    const page = usePage();

    const prefix = computed<UserRoutePrefix>(() => {
        const user = (page.props.auth as { user?: AuthUser } | undefined)?.user;

        return user?.role === "dosen" ? "dosen" : "mahasiswa";
    });

    return (name: string, params?: number | string | Record<string, unknown>): string =>
        route(`${prefix.value}.${name}`, params);
}
