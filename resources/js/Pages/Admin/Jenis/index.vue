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
import { useJenisBarang, type JenisBarang } from "./composables/useJenisBarang";
import type { PaginatorMeta } from "@/types/models";

const props = defineProps<{
    jenisBarangs: JenisBarang[];
    jenisBarangMeta: PaginatorMeta;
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
} = useJenisBarang(toRef(props, "jenisBarangs"), toRef(props, "jenisBarangMeta"));
</script>

<template>
    <Head title="Master Data - Jenis" />

    <AdminLayout>
        <div class="font-sans space-y-6">
            <PageHero
                breadcrumb="Master Data › Jenis"
                title="Data Jenis"
                subtitle="kelola jenis barang (alat / bahan) yang tersedia."
            >
                <template #actions>
                    <HeroButton @click="openCreateModal"><Plus class="size-4" />Add Jenis</HeroButton>
                </template>
            </PageHero>

            <DataTable
                :columns="[
                    { label: 'No', align: 'center', width: '56px' },
                    'Jenis',
                    { label: 'Aksi', align: 'center', width: '72px' },
                ]"
                min-width="0"
                :total="total"
                :current-page="currentPage"
                :total-pages="totalPages"
                :per-page="perPage"
                :loading="loading"
                @update:current-page="goToPage"
                empty-text="Belum ada data jenis barang."
                filtered-empty-text="Tidak ada jenis barang yang cocok."
                :is-filtered="!!search"
            >
                <template #filters>
                    <SearchBar v-model="search" placeholder="Cari..." />
                </template>

                <template #body="{ offset }">
                    <tr v-for="(item, index) in filteredItems" :key="item.id">
                        <td class="!text-center">{{ offset + index + 1 }}</td>

                        <td class="!text-gray-800 dark:!text-white/90">
                            {{ item.nama_jenis }}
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
                {{ modalMode === "create" ? "Tambah Jenis Barang" : "Edit Jenis Barang" }}
            </h2>

            <form @submit.prevent="submit" class="space-y-4">
                <div>
                    <InputLabel for="nama_jenis" value="Nama Jenis" required />
                    <TextInput
                        id="nama_jenis"
                        v-model="form.nama_jenis"
                        type="text"
                        class="mt-1.5 block w-full"
                        autofocus
                        placeholder="Contoh: Alat, Bahan"
                    />
                    <InputError :message="form.errors.nama_jenis" />
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton class="bg-gray-200 hover:!bg-red-500/10 hover:!text-red-600 dark:bg-gray-800 dark:hover:!bg-red-500/15 dark:hover:!text-red-400" @click="closeModal">Batal</SecondaryButton>
                    <PrimaryButton
                        :disabled="form.processing"
                        :show-icon="true"
                        class="bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] !text-white transition hover:brightness-110"
                    >
                        {{ form.processing ? "Menyimpan..." : "Simpan" }}
                    </PrimaryButton>
                </div>
            </form>

            <AuditLabel tipe="jenis_barangs" :id="editing?.id" />
        </Modal>

        <ConfirmDialog
            v-model:open="showDeleteDialog"
            title="Hapus Jenis Barang?"
            :description="`Jenis barang ${itemToDelete?.nama_jenis ?? ''} akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.`"
            confirm-label="Hapus"
            danger
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
