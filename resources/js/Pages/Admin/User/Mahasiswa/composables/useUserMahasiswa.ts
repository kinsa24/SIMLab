import { ref, watch, type Ref } from "vue";
import type { User, PaginatorMeta } from "@/types/models";
import { useMasterCrud } from "@/composables/useMasterCrud";

// Kelola User - Mahasiswa
// Create + edit oleh admin; registrasi mandiri tetap tersedia.
// Password hanya diisi saat create.
// no_hp & alamat milik input mahasiswa sendiri saat finalisasi
// surat bebas lab — tidak dikirim dari UI admin.

export interface MahasiswaUserForm {
    identifier: string;
    nama_lengkap: string;
    email: string;
    prodi: string;
    password: string;
    password_confirmation: string;
}

/** Nilai query ?status= untuk filter server-side */
export type MahasiswaStatusFilter = "" | "aktif" | "bebas_lab";

export function useUserMahasiswa(users: Ref<User[]>, meta: Ref<PaginatorMeta>) {
    // Init dari URL (?status=) agar refresh tombol/tab browser tetap terfilter
    const urlQuery = typeof window !== "undefined"
        ? new URLSearchParams(window.location.search)
        : new URLSearchParams();
    const filterStatus = ref<MahasiswaStatusFilter>(
        (urlQuery.get("status") as MahasiswaStatusFilter | null) ?? "",
    );

    const { crud, currentPage, totalPages, total, perPage, goToPage, apply, loading } = useMasterCrud<User, MahasiswaUserForm>({
        items: users,
        meta,
        url: "/admin/users/mahasiswa",
        formDefaults: {
            identifier: "",
            nama_lengkap: "",
            email: "",
            prodi: "",
            password: "",
            password_confirmation: "",
        },
        toForm: (user) => ({
            identifier: user.identifier,
            nama_lengkap: user.nama_lengkap,
            email: user.email ?? "",
            prodi: user.prodi ?? "",
            password: "",
            password_confirmation: "",
        }),
        // Pencarian + filter status diproses server side (?q= & ?status=).
        searchFields: () => [],
        extraParams: () => ({ status: filterStatus.value }),
        urls: {
            store: "/admin/users/mahasiswa",
            update: (id) => `/admin/users/mahasiswa/${id}`,
            destroy: (id) => `/admin/users/mahasiswa/${id}`,
        },
    });

    watch(filterStatus, () => apply());

    return {
        ...crud,
        filterStatus,
        currentPage,
        totalPages,
        total,
        perPage,
        goToPage,
        loading,
    };
}
