<script setup lang="ts">
import { toRef } from "vue";
import PageHero from "@/Components/Hero/PageHero.vue";
import HeroButton from "@/Components/Button/HeroButton.vue";
import SearchBar from "@/Components/Search/SearchBar.vue";
import DataTable from "@/Components/Table/DataTable.vue";
import ActionDropdown from "@/Components/Dropdown/ActionDropdown.vue";
import ActionDropdownItem from "@/Components/Dropdown/ActionDropdownItem.vue";
import ConfirmDialog from "@/Components/Modal/ConfirmDialog.vue";
import BarangImage from "@/Components/Image/BarangImage.vue";
import { Plus, SquarePen, Trash2 } from "lucide-vue-next";
import type { LaboratoriumLandingAdmin } from "@/types/informasiPublik";
import { useLaboratoriumLanding } from "./composables/useLaboratoriumLanding";
import LaboratoriumFormModal from "./LaboratoriumFormModal.vue";
import TabNav from "../TabNav.vue";
import type { TabKey } from "../tabs";

const props = defineProps<{
    laboratoriumLandings: LaboratoriumLandingAdmin[];
}>();

const emit = defineEmits<{
    (e: "pilih", tab: TabKey): void;
}>();

const {
    search, filteredItems, showModal, editing, modalMode, form,
    openCreateModal, openEditModal, closeModal, submit,
    showDeleteDialog, itemToDelete, openDeleteDialog, confirmDelete,
    currentPage, totalPages, total, perPage, goToPage, loading,
} = useLaboratoriumLanding(toRef(props, "laboratoriumLandings"));
</script>

<template>
    <div>
        <div class="font-sans space-y-6">
            <PageHero
                breadcrumb="Laboratorium"
                title="Kelola Laboratorium"
                subtitle="data laboratorium yang tampil di landing page. Terpisah dari master data laboratorium."
            >
                <template #actions>
                    <HeroButton @click="openCreateModal"><Plus class="size-4" />Tambah Laboratorium</HeroButton>
                </template>
            </PageHero>

            <TabNav active="laboratorium" @pilih="emit('pilih', $event)" />

            <DataTable
                :columns="[
                    { label: 'No', align: 'center', width: '56px' },
                    'Laboratorium',
                    'Deskripsi',
                    { label: 'Urutan', align: 'center', width: '80px' },
                    { label: 'Gambar', align: 'center', width: '120px' },
                    { label: 'Aksi', align: 'center', width: '72px' },
                ]"
                min-width="48rem"
                :total="total"
                :current-page="currentPage"
                :total-pages="totalPages"
                :per-page="perPage"
                :loading="loading"
                @update:current-page="goToPage"
                empty-text="Belum ada data laboratorium."
                filtered-empty-text="Tidak ada laboratorium yang cocok."
                :is-filtered="!!search"
            >
                <template #filters>
                    <SearchBar v-model="search" placeholder="Cari laboratorium..." />
                </template>

                <template #body="{ offset }">
                    <tr v-for="(item, index) in filteredItems" :key="item.id">
                        <td class="!text-center">{{ offset + index + 1 }}</td>
                        <td class="!text-gray-800 dark:!text-white/90">{{ item.nama_lab }}</td>
                        <td class="max-w-[20rem]">
                            <span class="line-clamp-2 text-gray-600 dark:text-gray-300">
                                {{ item.deskripsi || "-" }}
                            </span>
                        </td>
                        <td class="!text-center">{{ item.urutan }}</td>
                        <td class="!text-center">
                            <div class="mx-auto w-20 overflow-hidden rounded-md">
                                <BarangImage
                                    :src="item.url_foto"
                                    :alt="`Foto ${item.nama_lab}`"
                                    icon-class="h-4 w-4"
                                    :blur="false"
                                />
                            </div>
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

        <LaboratoriumFormModal
            :open="showModal"
            :mode="modalMode"
            :id="editing?.id ?? null"
            :form="form"
            :punya-foto="editing?.punya_foto ?? false"
            :current-foto-url="editing?.url_foto ?? null"
            @close="closeModal"
            @submit="submit"
        />

        <ConfirmDialog
            v-model:open="showDeleteDialog"
            title="Hapus Laboratorium?"
            :description="`'${itemToDelete?.nama_lab ?? ''}' akan dihapus dari landing page.`"
            confirm-label="Hapus"
            danger
            @confirm="confirmDelete"
        />
    </div>
</template>