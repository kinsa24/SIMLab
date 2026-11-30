import { computed, onUnmounted, ref, watch, type Ref } from "vue";
import type { Barang, FilterGroup, JenisBarang, Kategori, Satuan, Laboratorium, PaginatorMeta } from "@/types/models";
import type { FilterChip } from "@/Components/Search/ActiveFilters.vue";
import { useCrudResource } from "@/composables/useCrudResource";
import { useServerPagination } from "@/composables/useServerPagination";
import { onRealtimeStok, type StokUpdateItem } from "@/lib/realtimeReload";

export type { Barang, JenisBarang, Kategori, Satuan, Laboratorium };

/** Stok baru = stok fisik hasil pengadaan yang masih di rak. */
export const stokBaru = (barang: Barang): number => barang.stok;

/** Stok bekas = unit alat yang kembali baik; null untuk bahan. */
export const stokBekas = (barang: Barang): number | null => barang.stok_bekas ?? null;

/** Hanya alat yang punya konsep stok bekas (bahan habis pakai tidak). */
export const punyaStokBekas = (barang: Barang): boolean =>
    barang.stok_bekas !== null && barang.stok_bekas !== undefined;

interface BarangForm {
    nama_barang: string;
    jenis_id: number | "";
    kategori_id: number | "";
    satuan_id: number | "";
    laboratorium_id: number | "";
    spesifikasi: string;
    gambar: File | null;
    hapus_gambar: boolean;
}

export interface BarangStats {
    total: number;
    stok_baru: number;
    stok_bekas: number;
}

export function useBarang(
    barangs: Ref<Barang[]>,
    meta: Ref<PaginatorMeta>,
    statsServer: Ref<BarangStats>,
    filterGroupsServer: Ref<FilterGroup[]>,
) {
    // Id terpilih per grup, diinisialisasi dari query string (?jenis=3&kategori=1)
    const query = typeof window !== "undefined"
        ? new URLSearchParams(window.location.search)
        : new URLSearchParams();
    const readIds = (key: string) =>
        query
            .getAll(key)
            .map(Number)
            .filter((n) => !Number.isNaN(n) && n > 0);

    const filters = ref<Record<string, number[]>>({
        jenis: readIds("jenis"),
        kategori: readIds("kategori"),
        laboratorium: readIds("laboratorium"),
    });

    const crud = useCrudResource<Barang, BarangForm>({
        items: barangs,
        serverSide: true,
        formDefaults: {
            nama_barang: "",
            jenis_id: "",
            kategori_id: "",
            satuan_id: "",
            laboratorium_id: "",
            spesifikasi: "",
            gambar: null,
            hapus_gambar: false,
        },
        toForm: (item) => ({
            nama_barang: item.nama_barang,
            jenis_id: item.jenis_id,
            kategori_id: item.kategori_id,
            satuan_id: item.satuan_id,
            laboratorium_id: item.laboratorium_id,
            spesifikasi: item.spesifikasi ?? "",
            gambar: null,
            hapus_gambar: false,
        }),
        searchFields: (item) => [item.nama_barang, item.kode_barang],
        urls: {
            store: stafPath("/admin/data-alat-bahan"),
            update: (id: number) => stafPath(`/admin/data-alat-bahan/${id}`),
            destroy: (id: number) => stafPath(`/admin/data-alat-bahan/${id}`),
        },
        skipUpdateIfUnchanged: true,
        methodSpoofForUpdate: true,
    });

    const { currentPage, totalPages, total, perPage, goTo: goToPage, apply, loading } =
        useServerPagination({
            url: stafPath("/admin/data-alat-bahan"),
            meta: () => meta.value,
            params: () => ({
                q: crud.search.value.trim(),
                jenis: filters.value.jenis,
                kategori: filters.value.kategori,
                laboratorium: filters.value.laboratorium,
            }),
        });

    watch(crud.search, () => apply());
    watch(filters, () => apply());

    // Modal import Excel
    const showImport = ref(false);

    // Satu chip per pilihan yang dicentang, key berbentuk "jenis:3"
    const activeFilters = computed<FilterChip[]>(() => {
        const chips: FilterChip[] = [];
        for (const group of filterGroupsServer.value) {
            const selected = filters.value[group.key] ?? [];
            for (const opt of group.options) {
                if (selected.includes(opt.id)) {
                    chips.push({
                        key: `${group.key}:${opt.id}`,
                        label: opt.label,
                    });
                }
            }
        }
        return chips;
    });

    const removeFilter = (key: string) => {
        const [group, rawId] = key.split(":");
        const id = Number(rawId);
        if (!group || Number.isNaN(id)) return;
        filters.value = {
            ...filters.value,
            [group]: (filters.value[group] ?? []).filter((x) => x !== id),
        };
    };

    const clearAllFilters = () => {
        filters.value = { jenis: [], kategori: [], laboratorium: [] };
    };

    // --------------------------------------------------------
    // Stok realtime: perbarui angka stok di halaman ini langsung dari payload
    // event. Tidak ada router.reload / request HTTP. Event sudah digabung
    // 300 ms dan ditunda saat tab tidak aktif oleh realtimeReload.ts.
    // --------------------------------------------------------
    const stopStokRealtime = onRealtimeStok((items: StokUpdateItem[]) => {
        const perubahanPerBarang = new Map(
            items.map((item) => [item.id, item]),
        );

        if (
            !barangs.value.some((barang) => perubahanPerBarang.has(barang.id))
        ) {
            return;
        }

        barangs.value = barangs.value.map((barang) => {
            const perubahan = perubahanPerBarang.get(barang.id);

            if (!perubahan) {
                return barang;
            }

            return {
                ...barang,
                stok: perubahan.stok_tersedia,
                // Stok bekas hanya bermakna untuk alat.
                stok_bekas: barang.jenis?.wajib_dikembalikan
                    ? perubahan.stok_bekas
                    : null,
            };
        });

        // Jaga modal edit tetap sinkron bila barang yang diedit ikut berubah.
        if (crud.editing.value) {
            const perubahan = perubahanPerBarang.get(crud.editing.value.id);

            if (perubahan) {
                crud.editing.value = {
                    ...crud.editing.value,
                    stok: perubahan.stok_tersedia,
                    stok_bekas: crud.editing.value.jenis?.wajib_dikembalikan
                        ? perubahan.stok_bekas
                        : null,
                };
            }
        }
    });

    onUnmounted(stopStokRealtime);

    return {
        search: crud.search,
        filters,
        stats: statsServer,
        filteredBarangs: crud.filteredItems,
        currentPage,
        totalPages,
        total,
        perPage,
        goToPage,
        loading,
        showModal: crud.showModal,
        modalMode: crud.modalMode,
        editingItem: crud.editing,
        form: crud.form,
        openCreateModal: crud.openCreateModal,
        openEditModal: crud.openEditModal,
        closeModal: crud.closeModal,
        submit: crud.submit,
        showDeleteDialog: crud.showDeleteDialog,
        barangToDelete: crud.itemToDelete,
        openDeleteDialog: crud.openDeleteDialog,
        confirmDelete: crud.confirmDelete,
        showImport,
        filterGroups: filterGroupsServer,
        activeFilters,
        removeFilter,
        clearAllFilters,
    };
}
