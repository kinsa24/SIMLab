import type { Ref } from "vue";
import type { User, PaginatorMeta } from "@/types/models";
import { useMasterCrud } from "@/composables/useMasterCrud";

// Kelola User - Dosen
// Create + edit oleh admin. Password hanya diisi saat create;
// reset password akun lama lewat command `user:password`.

export interface DosenUserForm {
    identifier: string;
    email: string;
    nama_lengkap: string;
    password: string;
    password_confirmation: string;
}

export function useUserDosen(users: Ref<User[]>, meta: Ref<PaginatorMeta>) {
    const { crud, currentPage, totalPages, total, perPage, goToPage, loading } = useMasterCrud<User, DosenUserForm>({
        items: users,
        meta,
        url: "/admin/users/dosen",
        formDefaults: {
            identifier: "",
            email: "",
            nama_lengkap: "",
            password: "",
            password_confirmation: "",
        },
        toForm: (user) => ({
            identifier: user.identifier,
            email: user.email ?? "",
            nama_lengkap: user.nama_lengkap,
            password: "",
            password_confirmation: "",
        }),
        // Pencarian diproses server side (?q=) — tidak ada filter lokal.
        searchFields: () => [],
        urls: {
            store: "/admin/users/dosen",
            update: (id) => `/admin/users/dosen/${id}`,
            destroy: (id) => `/admin/users/dosen/${id}`,
        },
    });

    return {
        ...crud,
        currentPage,
        totalPages,
        total,
        perPage,
        goToPage,
        loading,
    };
}
