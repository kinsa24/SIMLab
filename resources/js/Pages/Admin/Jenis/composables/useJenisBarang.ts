import type { Ref } from "vue";
import type { JenisBarang, PaginatorMeta } from "@/types/models";
import { useMasterCrud } from "@/composables/useMasterCrud";

export type { JenisBarang };

interface JenisBarangForm {
    nama_jenis: string;
}

export function useJenisBarang(jenisBarangs: Ref<JenisBarang[]>, meta: Ref<PaginatorMeta>) {
    const { crud, currentPage, totalPages, total, perPage, goToPage, loading } = useMasterCrud<JenisBarang, JenisBarangForm>({
        items: jenisBarangs,
        meta,
        url: stafPath("/admin/jenis"),
        formDefaults: {
            nama_jenis: "",
        },
        toForm: (item) => ({
            nama_jenis: item.nama_jenis,
        }),
        searchFields: (item) => [item.nama_jenis],
        urls: {
            store: stafPath("/admin/jenis"),
            update: (id) => stafPath(`/admin/jenis/${id}`),
            destroy: (id) => stafPath(`/admin/jenis/${id}`),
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
