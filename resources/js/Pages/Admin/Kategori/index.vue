<script setup lang="ts">
import { computed, toRef } from "vue";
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
import { useKategori } from "./composables/useKategori";
import type { Kategori, PaginatorMeta } from "@/types/models";

const props = defineProps<{
    kategoris: Kategori[];
    kategoriMeta: PaginatorMeta;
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
} = useKategori(toRef(props, "kategoris"), toRef(props, "kategoriMeta"));

const prefixTerkunci = computed(() => modalMode.value === "edit" && (editing.value?.barangs_count ?? 0) > 0);
</script>

<template>
    <Head title="Kategori" />

    <AdminLayout>
        <div class="font-sans space-y-6">
            <PageHero breadcrumb="Master Data › Kategori" title="Data Kategori" subtitle="kelola kategori barang Alat dan Bahan laboratorium.">
                <template #actions>
                    <HeroButton @click="openCreateModal"><Plus class="size-4" />Add Kategori</HeroButton>
                </template>
            </PageHero>

            <DataTable
                :columns="[
                    { label: 'No', align: 'center', width: '56px' },
                    'Kategori',
                    'Kode Prefix',
                    { label: 'Aksi', align: 'center', width: '72px' },
                ]"
                min-width="0"
                :total="total"
                :current-page="currentPage"
                :total-pages="totalPages"
                :per-page="perPage"
                :loading="loading"
                @update:current-page="goToPage"
                empty-text="Belum ada data kategori."
                filtered-empty-text="Tidak ada kategori yang cocok."
                :is-filtered="!!search"
            >
                <template #filters>
                    <SearchBar v-model="search" placeholder="Cari..." />
                </template>

                <template #body="{ offset }">
                    <tr v-for="(kategori, index) in filteredItems" :key="kategori.id">
                        <td class="!text-center">{{ offset + index + 1 }}</td>

                        <td class="!text-gray-800 dark:!text-white/90">
                            {{ kategori.nama_kategori }}
                        </td>

                        <td>
                            <span
                                class="inline-flex rounded-md bg-gray-100 px-2 py-1 font-mono text-xs font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300"
                            >
                                {{ kategori.kode_prefix }}
                            </span>
                        </td>

                        <td class="!whitespace-nowrap !text-center">
                            <ActionDropdown>
                                <ActionDropdownItem :icon="SquarePen" label="Edit" @click="openEditModal(kategori)" />
                                <ActionDropdownItem :icon="Trash2" label="Hapus" variant="danger" @click="openDeleteDialog(kategori)" />
                            </ActionDropdown>
                        </td>
                    </tr>
                </template>
            </DataTable>
        </div>

        <Modal :open="showModal" @close="closeModal">
            <h2 class="mb-4 text-base sm:text-lg font-semibold text-gray-900 dark:text-gray-100">
                {{ modalMode === "edit" ? "Edit Kategori" : "Tambah Kategori" }}
            </h2>

            <form @submit.prevent="submit" class="space-y-4">
                <div>
                    <InputLabel for="nama_kategori" value="Nama Kategori" required />
                    <TextInput
                        id="nama_kategori"
                        v-model="form.nama_kategori"
                        type="text"
                        class="mt-1.5 block w-full"
                        autofocus
                        placeholder="Contoh: Komputer"
                    />
                    <InputError :message="form.errors.nama_kategori" />
                </div>

                <div>
                    <InputLabel for="kode_prefix" value="Kode Prefix" required />
                    <TextInput
                        id="kode_prefix"
                        v-model="form.kode_prefix"
                        type="text"
                        maxlength="5"
                        :disabled="prefixTerkunci"
                        class="mt-1.5 block w-full uppercase disabled:cursor-not-allowed disabled:opacity-60"
                        placeholder="Contoh: KOM"
                    />
                    <p v-if="prefixTerkunci" class="mt-1 flex items-start gap-1 text-xs italic text-red-500 dark:text-red-400">
                        <span class="leading-none">*</span>
                        <span> Prefix terkunci karena kategori sudah dipakai {{ editing?.barangs_count }} barang. </span>
                    </p>
                    <InputError :message="form.errors.kode_prefix" />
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

            <AuditLabel tipe="kategoris" :id="editing?.id" />
        </Modal>

        <!-- Dialog Hapus -->
        <ConfirmDialog
            v-model:open="showDeleteDialog"
            title="Hapus Kategori?"
            :description="`Kategori ${itemToDelete?.nama_kategori ?? ''} akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.`"
            confirm-label="Hapus"
            danger
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
