import type { Ref } from "vue";
import type { Kategori, PaginatorMeta } from "@/types/models";
import { useMasterCrud } from "@/composables/useMasterCrud";

interface KategoriForm {
    nama_kategori: string;
    kode_prefix: string;
}

export function useKategori(kategoris: Ref<Kategori[]>, meta: Ref<PaginatorMeta>) {
    const { crud, currentPage, totalPages, total, perPage, goToPage, loading } = useMasterCrud<Kategori, KategoriForm>({
        items: kategoris,
        meta,
        url: stafPath("/admin/kategori"),
        formDefaults: {
            nama_kategori: "",
            kode_prefix: "",
        },
        toForm: (item) => ({
            nama_kategori: item.nama_kategori,
            kode_prefix: item.kode_prefix,
        }),
        searchFields: (item) => [item.nama_kategori, item.kode_prefix],
        urls: {
            store: stafPath("/admin/kategori"),
            update: (id) => stafPath(`/admin/kategori/${id}`),
            destroy: (id) => stafPath(`/admin/kategori/${id}`),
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
