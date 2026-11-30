import type { Ref } from "vue";
import type { User, PaginatorMeta } from "@/types/models";
import { useMasterCrud } from "@/composables/useMasterCrud";

// Kelola User - Laboran
// Create + edit oleh admin. Login memakai username. Foto profil
// tidak diatur di sini — laboran mengunggahnya sendiri lewat menu
// Profil (menyusul).
// Password hanya diisi saat create; akun lama lewat Reset Password.

export interface LaboranUserForm {
    username: string;
    nama_lengkap: string;
    email: string;
    password: string;
    password_confirmation: string;
}

export function useUserLaboran(users: Ref<User[]>, meta: Ref<PaginatorMeta>) {
    const { crud, currentPage, totalPages, total, perPage, goToPage, loading } =
        useMasterCrud<User, LaboranUserForm>({
            items: users,
            meta,
            url: "/admin/users/laboran",
            formDefaults: {
                username: "",
                nama_lengkap: "",
                email: "",
                password: "",
                password_confirmation: "",
            },
            toForm: (user) => ({
                username: user.username ?? user.identifier,
                nama_lengkap: user.nama_lengkap,
                email: user.email ?? "",
                password: "",
                password_confirmation: "",
            }),
            // Pencarian diproses server side (?q=) — tidak ada filter lokal.
            searchFields: () => [],
            urls: {
                store: "/admin/users/laboran",
                update: (id) => `/admin/users/laboran/${id}`,
                destroy: (id) => `/admin/users/laboran/${id}`,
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
