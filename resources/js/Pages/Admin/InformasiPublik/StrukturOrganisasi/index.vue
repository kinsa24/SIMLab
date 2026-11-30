<script setup lang="ts">
import { toRef } from "vue";
import PageHero from "@/Components/Hero/PageHero.vue";
import HeroButton from "@/Components/Button/HeroButton.vue";
import SearchBar from "@/Components/Search/SearchBar.vue";
import DataTable from "@/Components/Table/DataTable.vue";
import ActionDropdown from "@/Components/Dropdown/ActionDropdown.vue";
import ActionDropdownItem from "@/Components/Dropdown/ActionDropdownItem.vue";
import ConfirmDialog from "@/Components/Modal/ConfirmDialog.vue";
import { Plus, SquarePen, Trash2 } from "lucide-vue-next";
import type { StrukturAdmin } from "@/types/informasiPublik";
import { useStruktur } from "./composables/useStruktur";
import StrukturFormModal from "./StrukturFormModal.vue";
import TabNav from "../TabNav.vue";
import type { TabKey } from "../tabs";

const props = defineProps<{
    strukturOrganisasis: StrukturAdmin[];
}>();

const emit = defineEmits<{
    (e: "pilih", tab: TabKey): void;
}>();

const {
    search, filteredItems, showModal, editing, modalMode, form,
    openCreateModal, openEditModal, closeModal, submit,
    showDeleteDialog, itemToDelete, openDeleteDialog, confirmDelete,
    currentPage, totalPages, total, perPage, goToPage, loading,
} = useStruktur(toRef(props, "strukturOrganisasis"));
</script>

<template>
    <div>
        <div class="font-sans space-y-6">
            <PageHero breadcrumb="Struktur Organisasi" title="Struktur Organisasi" subtitle="daftar pengelola laboratorium yang tampil di landing page.">
                <template #actions>
                    <HeroButton @click="openCreateModal"><Plus class="size-4" />Tambah Anggota</HeroButton>
                </template>
            </PageHero>

            <TabNav active="struktur" @pilih="emit('pilih', $event)" />

            <DataTable
                :columns="[
                    { label: 'No', align: 'center', width: '56px' },
                    'Nama',
                    'Jabatan',
                    { label: 'Urutan', align: 'center', width: '80px' },
                    { label: 'Aksi', align: 'center', width: '72px' },
                ]"
                min-width="42rem"
                :total="total"
                :current-page="currentPage"
                :total-pages="totalPages"
                :per-page="perPage"
                :loading="loading"
                @update:current-page="goToPage"
                empty-text="Belum ada data struktur organisasi."
                filtered-empty-text="Tidak ada anggota yang cocok."
                :is-filtered="!!search"
            >
                <template #filters>
                    <SearchBar v-model="search" placeholder="Cari nama/jabatan..." />
                </template>

                <template #body="{ offset }">
                    <tr v-for="(item, index) in filteredItems" :key="item.id">
                        <td class="!text-center">{{ offset + index + 1 }}</td>
                        <td class="!text-gray-800 dark:!text-white/90">{{ item.nama }}</td>
                        <td>{{ item.jabatan }}</td>
                        <td class="!text-center">{{ item.urutan }}</td>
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

        <StrukturFormModal
            :open="showModal"
            :mode="modalMode"
            :id="editing?.id ?? null"
            :form="form"
            :current-foto-url="editing?.url_foto ?? null"
            @close="closeModal"
            @submit="submit"
        />

        <ConfirmDialog
            v-model:open="showDeleteDialog"
            title="Hapus Anggota Struktur?"
            :description="`'${itemToDelete?.nama ?? ''}' akan dihapus dari struktur organisasi.`"
            confirm-label="Hapus"
            danger
            @confirm="confirmDelete"
        />
    </div>
</template>
