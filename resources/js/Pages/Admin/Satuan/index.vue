<script setup lang="ts">
import { toRef } from "vue";
import AdminLayout from "@/Layouts/AdminLayouts/index.vue";
import { Head } from "@inertiajs/vue3";
import SearchBar from "@/Components/Search/SearchBar.vue";
import TextInput from "@/Components/Input/TextInput.vue";
import InputLabel from "@/Components/Select/InputLabel.vue";
import InputError from "@/Components/Input/InputError.vue";
import HeroButton from "@/Components/Button/HeroButton.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import SecondaryButton from "@/Components/Button/SecondaryButton.vue";
import { Plus, SquarePen, Trash2 } from "lucide-vue-next";
import ActionDropdown from "@/Components/Dropdown/ActionDropdown.vue";
import ActionDropdownItem from "@/Components/Dropdown/ActionDropdownItem.vue";
import ConfirmDialog from "@/Components/Modal/ConfirmDialog.vue";
import Modal from "@/Components/Modal/Modal.vue";
import DataTable from "@/Components/Table/DataTable.vue";
import PageHero from "@/Components/Hero/PageHero.vue";
import AuditLabel from "@/Components/Audit/AuditLabel.vue";
import { useSatuan, type Satuan } from "./composables/useSatuan";
import type { PaginatorMeta } from "@/types/models";

const props = defineProps<{
    satuans: Satuan[];
    satuanMeta: PaginatorMeta;
}>();

const {
    search,
    filteredItems,
    currentPage,
    totalPages,
    total,
    perPage,
    goToPage,
    loading,
    showModal,
    modalMode,
    editing,
    form,
    openCreateModal,
    openEditModal,
    closeModal,
    submit,
    showDeleteDialog,
    itemToDelete,
    openDeleteDialog,
    confirmDelete,
} = useSatuan(toRef(props, "satuans"), toRef(props, "satuanMeta"));
</script>

<template>
    <Head title="Master Data - Satuan" />

    <AdminLayout>
        <div class="font-sans space-y-6">
            <PageHero breadcrumb="Master Data › Satuan" title="Data Satuan" subtitle="kelola satuan barang inventaris laboratorium.">
                <template #actions>
                    <HeroButton @click="openCreateModal"><Plus class="size-4" />Add Satuan</HeroButton>
                </template>
            </PageHero>

            <DataTable
                :columns="[{ label: 'No', align: 'center', width: '56px' }, 'Satuan', { label: 'Aksi', align: 'center', width: '72px' }]"
                min-width="0"
                :total="total"
                :current-page="currentPage"
                :total-pages="totalPages"
                :per-page="perPage"
                :loading="loading"
                @update:current-page="goToPage"
                empty-text="Belum ada data satuan."
                filtered-empty-text="Tidak ada satuan yang cocok."
                :is-filtered="!!search"
            >
                <template #filters>
                    <SearchBar v-model="search" placeholder="Cari..." />
                </template>

                <template #body="{ offset }">
                    <tr v-for="(item, index) in filteredItems" :key="item.id">
                        <td class="!text-center">{{ offset + index + 1 }}</td>

                        <td class="!text-gray-800 dark:!text-white/90">
                            {{ item.nama_satuan }}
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

        <!-- Modal Tambah/Edit -->
        <Modal :open="showModal" @close="closeModal">
            <h2 class="mb-4 text-base sm:text-lg font-semibold text-gray-900 dark:text-gray-100">
                {{ modalMode === "create" ? "Tambah Satuan" : "Edit Satuan" }}
            </h2>

            <form @submit.prevent="submit" class="space-y-4">
                <div>
                    <InputLabel for="nama_satuan" value="Nama Satuan" required />
                    <TextInput
                        id="nama_satuan"
                        v-model="form.nama_satuan"
                        type="text"
                        class="mt-1.5 block w-full"
                        autofocus
                        placeholder="Contoh: Pcs, Unit, Paket"
                    />
                    <InputError :message="form.errors.nama_satuan" />
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton
                        class="bg-gray-200 hover:!bg-red-500/10 hover:!text-red-600 dark:bg-gray-800 dark:hover:!bg-red-500/15 dark:hover:!text-red-400"
                        @click="closeModal"
                        >Batal</SecondaryButton
                    >
                    <PrimaryButton
                        :disabled="form.processing"
                        :show-icon="true"
                        class="bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] !text-white transition hover:brightness-110"
                    >
                        {{ form.processing ? "Menyimpan..." : "Simpan" }}
                    </PrimaryButton>
                </div>
            </form>

            <AuditLabel tipe="satuans" :id="editing?.id" />
        </Modal>

        <ConfirmDialog
            v-model:open="showDeleteDialog"
            title="Hapus Satuan?"
            :description="`Satuan ${itemToDelete?.nama_satuan ?? ''} akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.`"
            confirm-label="Hapus"
            danger
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
