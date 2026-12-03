import type { Ref } from "vue";
import type { Laboratorium, PaginatorMeta } from "@/types/models";
import { useMasterCrud } from "@/composables/useMasterCrud";

export type { Laboratorium };

interface LaboratoriumForm {
    nama_lab: string;
}

export function useLaboratorium(
    laboratoriums: Ref<Laboratorium[]>,
    meta: Ref<PaginatorMeta>,
) {
    const { crud, currentPage, totalPages, total, perPage, goToPage, loading } = useMasterCrud<Laboratorium, LaboratoriumForm>({
        items: laboratoriums,
        meta,
        url: stafPath("/admin/laboratorium"),
        formDefaults: {
            nama_lab: "",
        },
        toForm: (item) => ({
            nama_lab: item.nama_lab,
        }),
        searchFields: (lab) => [lab.nama_lab],
        urls: {
            store: stafPath("/admin/laboratorium"),
            update: (id) => stafPath(`/admin/laboratorium/${id}`),
            destroy: (id) => stafPath(`/admin/laboratorium/${id}`),
        },
        methodSpoofForUpdate: true,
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