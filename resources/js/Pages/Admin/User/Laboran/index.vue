<script setup lang="ts">
import { toRef } from "vue";
import AdminLayout from "@/Layouts/AdminLayouts/index.vue";
import { Head } from "@inertiajs/vue3";
import SearchBar from "@/Components/Search/SearchBar.vue";
import HeroButton from "@/Components/Button/HeroButton.vue";
import { Plus, SquarePen, KeyRound } from "lucide-vue-next";
import ActionDropdown from "@/Components/Dropdown/ActionDropdown.vue";
import ActionDropdownItem from "@/Components/Dropdown/ActionDropdownItem.vue";
import DataTable from "@/Components/Table/DataTable.vue";
import PageHero from "@/Components/Hero/PageHero.vue";
import UserIcon from "@/Components/Icons/UserIcon.vue";
import TabNav from "../TabNav.vue";
import ResetPasswordDialogs from "../ResetPasswordDialogs.vue";
import { useResetPassword } from "../composables/useResetPassword";
import { useUserLaboran } from "./composables/useUserLaboran";
import FormModal from "./FormModal.vue";
import type { User, PaginatorMeta } from "@/types/models";

const props = defineProps<{
    users: User[];
    userMeta: PaginatorMeta;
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
    form,
    openCreateModal,
    openEditModal,
    closeModal,
    submit,
} = useUserLaboran(toRef(props, "users"), toRef(props, "userMeta"));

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
} = useResetPassword("laboran");
</script>

<template>
    <Head title="Kelola User" />

    <AdminLayout>
        <div class="font-sans space-y-6">
            <PageHero breadcrumb="Kelola User" title="Kelola User" :icon="UserIcon">
                <template #actions>
                    <HeroButton @click="openCreateModal"><Plus class="size-4" />Tambah Laboran</HeroButton>
                </template>
            </PageHero>

            <TabNav active="laboran" />

            <DataTable
                :columns="[
                    { label: 'No', align: 'center', width: '56px' },
                    'Nama',
                    'Username',
                    'Email',
                    { label: 'Aksi', align: 'center', width: '72px' },
                ]"
                :total="total"
                :current-page="currentPage"
                :total-pages="totalPages"
                :per-page="perPage"
                :loading="loading"
                @update:current-page="goToPage"
                empty-text="Belum ada data laboran."
                :is-filtered="!!search"
                filtered-empty-text="Tidak ada laboran yang cocok."
            >
                <template #filters>
                    <SearchBar v-model="search" placeholder="Cari nama, username, atau email..." />
                </template>

                <template #body="{ offset }">
                    <tr v-for="(item, index) in filteredItems" :key="item.id">
                        <td class="!text-center">{{ offset + index + 1 }}</td>

                        <td class="!text-gray-800 dark:!text-white/90">{{ item.nama_lengkap }}</td>

                        <td class="!text-gray-800 dark:!text-white/90">
                            {{ item.username ?? item.identifier }}
                        </td>

                        <td class="!text-gray-800 dark:!text-white/90">
                            {{ item.email ?? "-" }}
                        </td>

                        <td class="!whitespace-nowrap !text-center">
                            <ActionDropdown>
                                <ActionDropdownItem :icon="SquarePen" label="Edit" @click="openEditModal(item)" />
                                <ActionDropdownItem :icon="KeyRound" label="Reset Password" @click="openResetPassword(item)" />
                            </ActionDropdown>
                        </td>
                    </tr>
                </template>
            </DataTable>
        </div>

        <FormModal :open="showModal" :mode="modalMode" :form="form" @close="closeModal" @submit="submit" />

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
    </AdminLayout>
</template>
