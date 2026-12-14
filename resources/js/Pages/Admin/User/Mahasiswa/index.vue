<script setup lang="ts">
import { toRef } from "vue";
import AdminLayout from "@/Layouts/AdminLayouts/index.vue";
import { Head } from "@inertiajs/vue3";
import SearchBar from "@/Components/Search/SearchBar.vue";
import HeroButton from "@/Components/Button/HeroButton.vue";
import { Plus, SquarePen, KeyRound, Trash2 } from "lucide-vue-next";
import ActionDropdown from "@/Components/Dropdown/ActionDropdown.vue";
import ActionDropdownItem from "@/Components/Dropdown/ActionDropdownItem.vue";
import ConfirmDialog from "@/Components/Modal/ConfirmDialog.vue";
import DataTable from "@/Components/Table/DataTable.vue";
import PageHero from "@/Components/Hero/PageHero.vue";
import FilterDropdown from "@/Components/Select/FilterDropdown.vue";
import UserIcon from "@/Components/Icons/UserIcon.vue";
import TabNav from "../TabNav.vue";
import ResetPasswordDialogs from "../ResetPasswordDialogs.vue";
import { useResetPassword } from "../composables/useResetPassword";
import { useUserMahasiswa } from "./composables/useUserMahasiswa";
import FormModal from "./FormModal.vue";
import type { User, PaginatorMeta } from "@/types/models";

const props = defineProps<{
    users: User[];
    userMeta: PaginatorMeta;
    prodis: string[];
}>();

const statusOptions = [
    { id: "aktif", label: "Aktif" },
    { id: "bebas_lab", label: "Bebas Lab" },
];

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
    form,
    editing,
    filterStatus,
    openCreateModal,
    openEditModal,
    closeModal,
    submit,
    showDeleteDialog,
    itemToDelete,
    openDeleteDialog,
    confirmDelete,
} = useUserMahasiswa(toRef(props, "users"), toRef(props, "userMeta"));

const {
    target: resetTarget,
    showConfirm: showResetConfirm,
    showResult: showResetResult,
    processing: resetProcessing,
    password: tempPassword,
    copied: passwordCopied,
    open: openResetPassword,
    cancel: cancelResetPassword,
    close: closeResetPassword,
    confirm: confirmResetPassword,
    copy: copyResetPassword,
} = useResetPassword("mahasiswa");
</script>

<template>
    <Head title="Kelola User" />

    <AdminLayout>
        <div class="font-sans space-y-6">
            <PageHero breadcrumb="Kelola User" title="Kelola User" :icon="UserIcon">
                <template #actions>
                    <HeroButton @click="openCreateModal"><Plus class="size-4" />Data Mahasiswa</HeroButton>
                </template>
            </PageHero>

            <TabNav active="mahasiswa" />

            <DataTable
                :columns="[
                    { label: 'No', align: 'center', width: '56px' },
                    'Nama',
                    { label: 'No. HP', width: '140px' },
                    'Prodi',
                    'Email',
                    { label: 'Status', align: 'center', width: '104px' },
                    { label: 'Aksi', align: 'center', width: '72px' },
                ]"
                min-width="64rem"
                :total="total"
                :current-page="currentPage"
                :total-pages="totalPages"
                :per-page="perPage"
                :loading="loading"
                @update:current-page="goToPage"
                empty-text="Belum ada data mahasiswa."
                :is-filtered="!!search || !!filterStatus"
                filtered-empty-text="Tidak ada mahasiswa yang cocok."
            >
                <template #filters>
                    <div class="flex w-full flex-row flex-nowrap items-center gap-3">
                        <div class="min-w-0 flex-1 sm:max-w-sm">
                            <SearchBar v-model="search" stretch placeholder="Cari nama atau NIM..." />
                        </div>

                        <FilterDropdown v-model="filterStatus" :options="statusOptions" placeholder="Semua Status" class="shrink-0" />
                    </div>
                </template>

                <template #body="{ offset }">
                    <tr v-for="(item, index) in filteredItems" :key="item.id">
                        <td class="!text-center">{{ offset + index + 1 }}</td>

                        <td class="!text-gray-800 dark:!text-white/90">
                            <span class="block leading-tight">{{ item.nama_lengkap }}</span>
                            <span class="block text-xs leading-none font-normal text-gray-500 dark:text-gray-400">{{
                                item.identifier
                            }}</span>
                        </td>

                        <td class="!whitespace-nowrap tabular-nums !text-gray-600 dark:!text-gray-300">{{ item.no_hp ?? "" }}</td>

                        <td class="!text-gray-600 dark:!text-gray-300">{{ item.prodi ?? "-" }}</td>

                        <td>
                            <span class="block max-w-[220px] truncate" :title="item.email ?? ''">
                                {{ item.email ?? "-" }}
                            </span>
                        </td>

                        <td class="!whitespace-nowrap !text-center">
                            <span
                                v-if="item.surat_bebas_lab_exists"
                                class="inline-flex items-center rounded-lg bg-blue-500/10 px-2.5 py-1 text-xs text-blue-600 dark:bg-blue-500/15 dark:text-blue-400"
                                >Bebas Lab</span
                            >
                            <span
                                v-else
                                class="inline-flex items-center rounded-lg bg-emerald-500/10 px-2.5 py-1 text-xs text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400"
                                >Aktif</span
                            >
                        </td>

                        <td class="!whitespace-nowrap !text-center">
                            <ActionDropdown>
                                <ActionDropdownItem :icon="SquarePen" label="Edit" @click="openEditModal(item)" />
                                <ActionDropdownItem :icon="KeyRound" label="Reset Password" @click="openResetPassword(item)" />
                                <ActionDropdownItem
                                    :icon="Trash2"
                                    label="Hapus"
                                    variant="danger"
                                    @click="openDeleteDialog(item)"
                                />
                            </ActionDropdown>
                        </td>
                    </tr>
                </template>
            </DataTable>
        </div>

        <FormModal
            :open="showModal"
            :mode="modalMode"
            :form="form"
            :editing="editing"
            :prodis="prodis"
            @close="closeModal"
            @submit="submit"
        />

        <ResetPasswordDialogs
            :target="resetTarget"
            :show-confirm="showResetConfirm"
            :show-result="showResetResult"
            :processing="resetProcessing"
            :password="tempPassword"
            :copied="passwordCopied"
            @confirm="confirmResetPassword"
            @cancel="cancelResetPassword"
            @close="closeResetPassword"
            @copy="copyResetPassword"
        />
        <ConfirmDialog
            v-model:open="showDeleteDialog"
            title="Hapus Mahasiswa?"
            :description="`Akun ${itemToDelete?.nama_lengkap ?? ''} (${itemToDelete?.identifier ?? ''}) beserta riwayat peminjaman, permintaan barang, feedback, dan surat bebas lab akan dihapus permanen. QR surat yang sudah dibagikan tidak berlaku lagi. Penghapusan ditolak bila masih ada peminjaman yang belum selesai.`"
            confirm-label="Hapus"
            danger
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
