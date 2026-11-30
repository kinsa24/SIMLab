<script setup lang="ts">
import { toRef, watch } from "vue";
import PageHero from "@/Components/Hero/PageHero.vue";
import HeroButton from "@/Components/Button/HeroButton.vue";
import SearchBar from "@/Components/Search/SearchBar.vue";
import FilterDropdown from "@/Components/Select/FilterDropdown.vue";
import DataTable from "@/Components/Table/DataTable.vue";
import ActionDropdown from "@/Components/Dropdown/ActionDropdown.vue";
import ActionDropdownItem from "@/Components/Dropdown/ActionDropdownItem.vue";
import ConfirmDialog from "@/Components/Modal/ConfirmDialog.vue";
import { Plus, SquarePen, Trash2 } from "lucide-vue-next";
import { formatTanggal } from "@/lib/tanggal";
import type { BeritaAdmin } from "@/types/informasiPublik";
import { useBerita } from "./composables/useBerita";
import BeritaFormModal from "./BeritaFormModal.vue";
import TabNav from "../TabNav.vue";
import type { TabKey } from "../tabs";

const props = defineProps<{
    beritas: BeritaAdmin[];
}>();

const emit = defineEmits<{
    (e: "pilih", tab: TabKey): void;
}>();

const {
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
    filterStatus,
    filterKategori,
    apply,
    currentPage,
    totalPages,
    total,
    perPage,
    goToPage,
    loading,
} = useBerita(toRef(props, "beritas"));

watch([filterStatus, filterKategori], () => apply());

const statusOptions = [
    { id: "draf", label: "Draf" },
    { id: "terbit", label: "Terbit" },
];

const kategoriOptions = [
    { id: "berita", label: "Berita" },
    { id: "informasi", label: "Informasi" },
];
</script>

<template>
    <div>
        <div class="font-sans space-y-6">
            <PageHero
                breadcrumb="Berita"
                title="Kelola Berita"
                subtitle="berita dan informasi yang tampil di landing page."
            >
                <template #actions>
                    <HeroButton @click="openCreateModal"><Plus class="size-4" />Tambah Berita</HeroButton>
                </template>
            </PageHero>

            <TabNav active="berita" @pilih="emit('pilih', $event)" />

            <DataTable
                :columns="[
                    { label: 'No', align: 'center', width: '56px' },
                    'Judul',
                    { label: 'Kategori', align: 'center', width: '120px' },
                    { label: 'Status', align: 'center', width: '90px' },
                    { label: 'Tanggal', align: 'center', width: '150px' },
                    { label: 'Aksi', align: 'center', width: '72px' },
                ]"
                min-width="48rem"
                :total="total"
                :current-page="currentPage"
                :total-pages="totalPages"
                :per-page="perPage"
                :loading="loading"
                @update:current-page="goToPage"
                empty-text="Belum ada berita."
                filtered-empty-text="Tidak ada berita yang cocok."
                :is-filtered="!!search || !!filterStatus || !!filterKategori"
            >
                <template #filters>
                    <div class="flex w-full flex-row flex-nowrap items-center gap-3">
                        <div class="min-w-0 flex-1 sm:max-w-sm">
                            <SearchBar v-model="search" stretch placeholder="Cari judul..." />
                        </div>

                        <FilterDropdown
                            v-model="filterStatus"
                            :options="statusOptions"
                            placeholder="Semua Status"
                            small-text
                            class="shrink-0"
                        />

                        <FilterDropdown
                            v-model="filterKategori"
                            :options="kategoriOptions"
                            placeholder="Semua Kategori"
                            small-text
                            class="shrink-0"
                        />
                    </div>
                </template>

                <template #body="{ offset }">
                    <tr v-for="(item, index) in filteredItems" :key="item.id">
                        <td class="!text-center">{{ offset + index + 1 }}</td>
                        <td class="!text-gray-800 dark:!text-white/90">{{ item.judul }}</td>
                        <td class="!text-center capitalize">{{ item.kategori }}</td>
                        <td class="!text-center">
                            <span
                                class="rounded-full px-2 py-0.5 text-xs font-semibold"
                                :class="
                                    item.status === 'terbit'
                                        ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300'
                                        : 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300'
                                "
                            >
                                {{ item.status }}
                            </span>
                        </td>
                        <td class="!text-center">{{ item.tanggal_terbit ? formatTanggal(item.tanggal_terbit) : "-" }}</td>
                        <td class="!whitespace-nowrap !text-center">
                            <ActionDropdown>
                                <ActionDropdownItem :icon="SquarePen" label="Edit" @click="openEditModal(item)" />
                                <ActionDropdownItem :icon="Trash2" label="Hapus" variant="danger" @click="openDeleteDialog(item)" />
                            </ActionDropdown>
                        </td>
                    </tr>
                </template>
            </DataTable>
        </div>

        <BeritaFormModal
            :open="showModal"
            :mode="modalMode"
            :id="editing?.id ?? null"
            :form="form"
            :current-sampul-url="editing?.url_sampul ?? null"
            :status-options="statusOptions"
            :kategori-options="kategoriOptions"
            @close="closeModal"
            @submit="submit"
        />

        <ConfirmDialog
            v-model:open="showDeleteDialog"
            title="Hapus Berita?"
            :description="`Berita '${itemToDelete?.judul ?? ''}' akan dihapus permanen.`"
            confirm-label="Hapus"
            danger
            @confirm="confirmDelete"
        />
    </div>
</template>
