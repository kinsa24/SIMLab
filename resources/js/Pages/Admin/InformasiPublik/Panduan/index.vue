<script setup lang="ts">
import { computed, toRef } from "vue";
import PageHero from "@/Components/Hero/PageHero.vue";
import HeroButton from "@/Components/Button/HeroButton.vue";
import SearchBar from "@/Components/Search/SearchBar.vue";
import DataTable from "@/Components/Table/DataTable.vue";
import ActionDropdown from "@/Components/Dropdown/ActionDropdown.vue";
import ActionDropdownItem from "@/Components/Dropdown/ActionDropdownItem.vue";
import ConfirmDialog from "@/Components/Modal/ConfirmDialog.vue";
import { Plus, SquarePen, Trash2 } from "lucide-vue-next";
import type { PanduanAdmin } from "@/types/informasiPublik";
import { usePanduan } from "./composables/usePanduan";
import PanduanFormModal from "./PanduanFormModal.vue";
import TabNav from "../TabNav.vue";
import type { TabKey } from "../tabs";

const props = defineProps<{
    panduans: PanduanAdmin[];
}>();

const emit = defineEmits<{
    (e: "pilih", tab: TabKey): void;
}>();

const {
    search, filteredItems, showModal, editing, modalMode, form,
    openCreateModal, openEditModal, closeModal, submit,
    showDeleteDialog, itemToDelete, openDeleteDialog, confirmDelete,
    currentPage, totalPages, total, perPage, goToPage, loading,
} = usePanduan(toRef(props, "panduans"));

const punyaFile = computed(() => editing.value?.punya_file ?? false);
</script>

<template>
    <div>
        <div class="font-sans space-y-6">
            <PageHero breadcrumb="Panduan" title="Kelola Panduan" subtitle="PDF panduan yang dapat diunduh pengunjung. Item tanpa file tampil 'Segera hadir'.">
                <template #actions>
                    <HeroButton @click="openCreateModal"><Plus class="size-4" />Tambah Panduan</HeroButton>
                </template>
            </PageHero>

            <TabNav active="panduan" @pilih="emit('pilih', $event)" />

            <DataTable
                :columns="[
                    { label: 'No', align: 'center', width: '56px' },
                    'Judul',
                    { label: 'Urutan', align: 'center', width: '80px' },
                    { label: 'File', align: 'center', width: '150px' },
                    { label: 'Aksi', align: 'center', width: '72px' },
                ]"
                min-width="42rem"
                :total="total"
                :current-page="currentPage"
                :total-pages="totalPages"
                :per-page="perPage"
                :loading="loading"
                @update:current-page="goToPage"
                empty-text="Belum ada panduan."
                filtered-empty-text="Tidak ada panduan yang cocok."
                :is-filtered="!!search"
            >
                <template #filters>
                    <SearchBar v-model="search" placeholder="Cari judul..." />
                </template>

                <template #body="{ offset }">
                    <tr v-for="(item, index) in filteredItems" :key="item.id">
                        <td class="!text-center">{{ offset + index + 1 }}</td>
                        <td class="!text-gray-800 dark:!text-white/90">{{ item.judul }}</td>
                        <td class="!text-center">{{ item.urutan }}</td>
                        <td class="!text-center">
                            <span
                                class="rounded-full px-2 py-0.5 text-xs font-semibold"
                                :class="item.punya_file
                                    ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300'
                                    : 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300'"
                            >
                                {{ item.punya_file ? "PDF terunggah" : "Segera hadir" }}
                            </span>
                        </td>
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

        <PanduanFormModal
            :open="showModal"
            :mode="modalMode"
            :id="editing?.id ?? null"
            :form="form"
            :punya-file="punyaFile"
            @close="closeModal"
            @submit="submit"
        />

        <ConfirmDialog
            v-model:open="showDeleteDialog"
            title="Hapus Panduan?"
            :description="`'${itemToDelete?.judul ?? ''}' beserta file PDF-nya akan dihapus permanen.`"
            confirm-label="Hapus"
            danger
            @confirm="confirmDelete"
        />
    </div>
</template>
