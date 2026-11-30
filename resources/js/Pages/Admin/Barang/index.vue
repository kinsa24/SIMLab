<script setup lang="ts">
import { ref, toRef, watch } from "vue";
import AdminLayout from "@/Layouts/AdminLayouts/index.vue";
import { Head } from "@inertiajs/vue3";
import HeroButton from "@/Components/Button/HeroButton.vue";
import ImportButton from "@/Components/Button/ImportButton.vue";
import { Plus } from "lucide-vue-next";
import ConfirmDialog from "@/Components/Modal/ConfirmDialog.vue";
import ImportBarang from "./ImportBarang.vue";
import CreateEditBarang from "./CreateEditBarang.vue";
import BarangHero from "./BarangHero.vue";
import BarangTable from "./BarangTable.vue";
import { useBarang, type BarangStats } from "./composables/useBarang";
import type { Barang, JenisBarang, Kategori, Satuan, Laboratorium, FilterGroup, PaginatorMeta, StokMenipis } from "@/types/models";

const props = defineProps<{
    barangs: Barang[];
    barangMeta: PaginatorMeta;
    barangStats: BarangStats;
    stokMenipis: StokMenipis;
    filterGroups: FilterGroup[];
    jenisBarangs: JenisBarang[];
    kategoris: Kategori[];
    satuans: Satuan[];
    laboratoriums: Laboratorium[];
}>();

/** Buka PDF label barang di tab baru; browser langsung menampilkan dialog cetak. */
const cetakLabel = (barang: Barang) => {
    window.open(stafPath(`/admin/data-alat-bahan/${barang.id}/label`), "_blank", "noopener");
};

// Salinan lokal agar stok dari event realtime bisa diganti tanpa memutasi
// props Inertia (props bersifat readonly). Data disegarkan lagi saat props
// berubah karena filter/pagination.
const barangsData = ref<Barang[]>(props.barangs.map((barang) => ({ ...barang })));

watch(
    () => props.barangs,
    (barangsBaru) => {
        barangsData.value = barangsBaru.map((barang) => ({ ...barang }));
    },
);

const {
    search,
    filters,
    stats,
    filteredBarangs,
    currentPage,
    totalPages,
    total,
    perPage,
    goToPage,
    loading,
    showModal,
    modalMode,
    editingItem,
    form,
    openCreateModal,
    openEditModal,
    closeModal,
    submit,
    showDeleteDialog,
    barangToDelete,
    openDeleteDialog,
    confirmDelete,
    showImport,
    filterGroups,
    activeFilters,
    removeFilter,
    clearAllFilters,
} = useBarang(barangsData, toRef(props, "barangMeta"), toRef(props, "barangStats"), toRef(props, "filterGroups"));
</script>

<template>
    <Head title="Master Data - Data Alat & Bahan" />

    <AdminLayout>
        <div class="font-sans space-y-6">
            <BarangHero :stats="stats" :stok-menipis="stokMenipis">
                <template #actions>
                    <ImportButton @click="showImport = true"> Import </ImportButton>
                    <HeroButton @click="openCreateModal"><Plus class="size-4" />Add Item</HeroButton>
                </template>
            </BarangHero>

            <BarangTable
                v-model:search="search"
                v-model:filters="filters"
                :rows="filteredBarangs"
                :total="total"
                :current-page="currentPage"
                :total-pages="totalPages"
                :per-page="perPage"
                :loading="loading"
                :filter-groups="filterGroups"
                :active-filters="activeFilters"
                @update:current-page="goToPage"
                @remove-filter="removeFilter"
                @clear-all-filters="clearAllFilters"
                @edit="openEditModal"
                @delete="openDeleteDialog"
                @label="cetakLabel"
            />
        </div>

        <!-- Modal Tambah/Edit -->
        <CreateEditBarang
            :open="showModal"
            :mode="modalMode"
            :id="editingItem?.id ?? null"
            :form="form"
            :jenis-barangs="jenisBarangs"
            :kategoris="kategoris"
            :satuans="satuans"
            :laboratoriums="laboratoriums"
            :gambar-url="editingItem?.url_gambar ?? null"
            @close="closeModal"
            @submit="submit"
        />

        <!-- Modal Import Excel -->
        <ImportBarang :open="showImport" @close="showImport = false" />

        <ConfirmDialog
            v-model:open="showDeleteDialog"
            title="Hapus Barang?"
            :description="`Barang ${barangToDelete?.nama_barang ?? ''} akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.`"
            confirm-label="Hapus"
            danger
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
