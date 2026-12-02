import { ref, computed, type Ref } from "vue";
import { useForm, router } from "@inertiajs/vue3";
import type { Page } from "@inertiajs/core";
import { filterBySearch } from "@/composables/usePagination";
import { flashFailed } from "@/lib/flash";

// MESIN CRUD GENERIK
// Satu implementer untuk pola master-data identik:
// search + filter, modal create/edit, submit, dialog hapus.

export interface CrudResourceConfig<T extends { id: number }, F extends Record<string, any>> {
    /** Sumber data dari server (props halaman) */
    items: Ref<T[]>;
    /** Nilai awal form */
    formDefaults: F;
    /** Salin nilai row ke field form saat edit */
    toForm: (item: T) => Partial<F>;
    /** Field yang dicocokkan dengan kata kunci pencarian */
    searchFields: (item: T) => (string | null | undefined)[];
    /** Filter tambahan di luar pencarian (mis. kategori/laboratorium) */
    extraFilter?: (item: T) => boolean;
    /**
     * true: search+filter+pagination diproses server-side.
     * `search` hanya jadi state UI yang dikirim lewat query string (?q=),
     * `filteredItems` pass-through (items sudah halaman aktif dari server).
     */
    serverSide?: boolean;
    /** Nama query param untuk init `search` dari URL (default "q") */
    searchParam?: string;
    urls: {
        store: string;
        update: (id: number) => string;
        destroy: (id: number) => string;
    };
    /** Lewati request PUT bila form tidak berubah dari nilai awal */
    skipUpdateIfUnchanged?: boolean;
    /** Gunakan POST + _method=put untuk endpoint yang menerima file saat edit */
    methodSpoofForUpdate?: boolean;
}

export function useCrudResource<T extends { id: number }, F extends Record<string, any>>(
    config: CrudResourceConfig<T, F>,
) {
    // --------------------------------------------------------
    // Search & Filter
    // --------------------------------------------------------

    const query = typeof window !== "undefined"
        ? new URLSearchParams(window.location.search)
        : new URLSearchParams();

    const search = ref(config.serverSide ? (query.get(config.searchParam ?? "q") ?? "") : "");

    const filteredItems = computed(() => {
        if (config.serverSide) {
            // Server sudah menerapkan filter + pagination (query string)
            return config.items.value;
        }

        const searched = filterBySearch(
            config.items.value,
            search.value,
            (item) => config.searchFields(item).map((value) => value ?? ""),
        );

        if (!config.extraFilter) {
            return searched;
        }

        return searched.filter(config.extraFilter);
    });

    // --------------------------------------------------------
    // Modal create/edit
    // --------------------------------------------------------

    const showModal = ref(false);
    const editing = ref<T | null>(null);
    let snapshot: F | null = null;

    const form = useForm<F>({ ...config.formDefaults });

    const modalMode = computed<"create" | "edit">(() =>
        editing.value ? "edit" : "create",
    );

    const openCreateModal = () => {
        editing.value = null;
        snapshot = null;
        form.reset();
        form.clearErrors();
        showModal.value = true;
    };

    const openEditModal = (item: T) => {
        editing.value = item;
        const values = {
            ...config.formDefaults,
            ...config.toForm(item),
        } as F;
        Object.assign(form, values);
        snapshot = { ...values };
        form.clearErrors();
        showModal.value = true;
    };

    const closeModal = () => {
        showModal.value = false;
        editing.value = null;
        snapshot = null;
        form.reset();
        form.clearErrors();
    };

    const hasChanges = () => {
        if (!snapshot) {
            return true;
        }

        const current = form as unknown as Record<string, unknown>;
        const original = snapshot as unknown as Record<string, unknown>;

        return Object.keys(original).some((key) => current[key] !== original[key]);
    };

    const submit = () => {
        const row = editing.value;

        if (row) {
            if (config.skipUpdateIfUnchanged && !hasChanges()) {
                closeModal();
                return;
            }

            const options = {
                onSuccess: (page: Page) => {
                    if (!flashFailed(page)) {
                        closeModal();
                    }
                },
            };

            if (config.methodSpoofForUpdate) {
                form.transform((data) => ({ ...data, _method: "put" }))
                    .post(config.urls.update(row.id), { ...options, forceFormData: true });
                form.transform((data) => data);
            } else {
                form.put(config.urls.update(row.id), options);
            }
            return;
        }

        form.post(config.urls.store, {
            // File (mis. foto) harus dikirim sebagai multipart; jangan
            // bergantung pada deteksi otomatis Inertia saja.
            forceFormData: true,
            onSuccess: (page) => {
                if (!flashFailed(page)) {
                    closeModal();
                }
            },
        });
    };

    // --------------------------------------------------------
    // Dialog hapus
    // --------------------------------------------------------

    const showDeleteDialog = ref(false);
    const itemToDelete = ref<T | null>(null);

    const openDeleteDialog = (item: T) => {
        itemToDelete.value = item;
        showDeleteDialog.value = true;
    };

    const confirmDelete = () => {
        if (!itemToDelete.value) {
            return;
        }

        router.delete(config.urls.destroy(itemToDelete.value.id), {
            onSuccess: (page) => {
                if (flashFailed(page)) {
                    return;
                }

                showDeleteDialog.value = false;
                itemToDelete.value = null;
            },
        });
    };

    return {
        search,
        filteredItems,
        showModal,
        editing,
        modalMode,
        form,
        openCreateModal,
        openEditModal,
        closeModal,
        submit,
        showDeleteDialog,
        itemToDelete,
        openDeleteDialog,
        confirmDelete,
    };
}
