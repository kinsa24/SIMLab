import { computed, ref, watch, type Ref } from "vue";
import { useCrudResource, type CrudResourceConfig } from "@/composables/useCrudResource";

export interface ClientCrudConfig<T extends { id: number }, F extends Record<string, any>>
    extends CrudResourceConfig<T, F> {
    /** Jumlah baris per halaman (default 10). */
    perPage?: number;
}

/**
 * Varian client-side dari useMasterCrud: pencarian, filter, dan pagination
 * diproses di browser (tanpa permintaan ke server). Dipakai halaman yang
 * seluruh datanya sudah dimuat sekali oleh server.
 */
export function useClientCrud<T extends { id: number }, F extends Record<string, any>>(
    config: ClientCrudConfig<T, F>,
) {
    const { perPage = 10, ...crudConfig } = config;

    const crud = useCrudResource<T, F>({ ...crudConfig, serverSide: false });

    const currentPage = ref(1);

    const total = computed(() => crud.filteredItems.value.length);
    const totalPages = computed(() => Math.max(1, Math.ceil(total.value / perPage)));

    const filteredItems = computed(() => {
        const start = (currentPage.value - 1) * perPage;
        return crud.filteredItems.value.slice(start, start + perPage);
    });

    const goToPage = (page: number) => {
        if (page < 1 || page > totalPages.value) {
            return;
        }

        currentPage.value = page;
    };

    // Kembali ke halaman pertama setiap kali hasil pencarian/filter berubah.
    watch(crud.filteredItems, () => {
        currentPage.value = 1;
    });

    const apply = () => {
        currentPage.value = 1;
    };

    return {
        crud,
        filteredItems,
        currentPage,
        totalPages,
        total,
        perPage,
        goToPage,
        apply,
        loading: ref(false) as Ref<boolean>,
    };
}
