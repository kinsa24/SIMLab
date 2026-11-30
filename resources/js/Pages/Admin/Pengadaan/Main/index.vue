<script setup lang="ts">
import { toRef } from "vue";
import AdminLayout from "@/Layouts/AdminLayouts/index.vue";
import { Head, Link } from "@inertiajs/vue3";
import FilterDropdown from "@/Components/Select/FilterDropdown.vue";
import DateRangeFilter from "@/Components/Select/DateRangeFilter.vue";
import DataTable from "@/Components/Table/DataTable.vue";
import HeroButton from "@/Components/Button/HeroButton.vue";
import PageHero from "@/Components/Hero/PageHero.vue";
import { Eye, Pencil, Plus, Trash2 } from "lucide-vue-next";
import ActionDropdown from "@/Components/Dropdown/ActionDropdown.vue";
import ActionDropdownItem from "@/Components/Dropdown/ActionDropdownItem.vue";
import ConfirmDialog from "@/Components/Modal/ConfirmDialog.vue";
import { useIndexPengadaan } from "../composables/useIndexPengadaan";
import { tanggalSaja } from "@/utils/date";
import type { Pengadaan, PaginatorMeta } from "@/types/models";

const props = defineProps<{
    pengadaans: Pengadaan[];
    pengadaanMeta: PaginatorMeta;
    periodeList: string[];
}>();

const {
    dateFrom,
    dateTo,
    filterPeriode,
    periodeOptions,
    rows,
    currentPage,
    totalPages,
    total,
    perPage,
    goToPage,
    loading,
    showDeleteDialog,
    rowToDelete,
    openDeleteDialog,
    confirmDelete,
    formatTanggal,
} = useIndexPengadaan(
    toRef(props, "pengadaans"),
    toRef(props, "pengadaanMeta"),
    toRef(props, "periodeList"),
);

const columns: (string | { label: string; align?: "center" | "right"; width?: string; class?: string })[] = [
    { label: "No", align: "center", width: "64px" },
    { label: "Tanggal", width: "22%" },
    { label: "Sumber", width: "20%" },
    { label: "Periode", width: "20%" },
    { label: "Status", width: "14%" },
    { label: "Aksi", align: "center", width: "88px" },
];

// Badge dua kondisi: Draft (amber) / Selesai (hijau)
const statusInfo = (status: string) =>
    status === "selesai"
        ? { label: "Selesai", class: "bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400" }
        : { label: "Draft", class: "bg-amber-500/10 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400" };

const resetFilters = () => {
    dateFrom.value = "";
    dateTo.value = "";
    filterPeriode.value = "";
};
</script>

<template>
    <Head title="Pengadaan" />

    <AdminLayout>
        <div class="font-sans space-y-6">
            <PageHero breadcrumb="Pengadaan" title="Data Pengadaan" subtitle="pengadaan barang masuk laboratorium.">
                <template #actions>
                    <HeroButton :as="Link" :href="stafPath('/admin/pengadaan/create')"><Plus class="size-4" />Create Pengadaan</HeroButton>
                </template>
            </PageHero>

            <!-- Content -->
            <DataTable
                :columns="columns"
                :total="total"
                :current-page="currentPage"
                :total-pages="totalPages"
                :per-page="perPage"
                :loading="loading"
                empty-text="Belum ada riwayat pengadaan."
                filtered-empty-text="Tidak ada pengadaan yang cocok."
                :is-filtered="!!dateFrom || !!dateTo || !!filterPeriode"
                @update:current-page="goToPage"
            >
                <template #filters>
                    <div class="grid w-full grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center sm:gap-3">
                        <DateRangeFilter v-model:from="dateFrom" v-model:to="dateTo" />

                        <FilterDropdown
                            v-model="filterPeriode"
                            :options="periodeOptions"
                            placeholder="Semua Periode"
                            no-min-width
                        />

                        <button
                            v-if="dateFrom || dateTo || filterPeriode"
                            type="button"
                            class="col-span-2 h-11 w-full rounded-lg px-3 text-sm font-medium text-gray-500 transition-colors hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-200 sm:col-span-1 sm:ml-auto sm:w-auto"
                            @click="resetFilters"
                        >
                            Reset
                        </button>
                    </div>
                </template>

                <template #body="{ offset }"> 
                    <tr v-for="(row, index) in rows" :key="row.id">
                        <td class="!text-center">{{ offset + index + 1 }}</td>

                        <td class="!whitespace-nowrap">{{ formatTanggal(row.tanggal) }}</td>

                        <td class="!whitespace-nowrap">
                            {{ row.sumber || "-" }}
                        </td>

                        <td class="!text-gray-700 dark:!text-gray-300">
                            {{ row.periode }}
                        </td>

                        <td>
                            <span
                                class="inline-flex items-center rounded-lg px-2 py-1 text-xs"
                                :class="statusInfo(row.status).class"
                            >
                                {{ statusInfo(row.status).label }}
                            </span>
                        </td>

                        <td class="!whitespace-nowrap !text-center">
                            <ActionDropdown>
                                <ActionDropdownItem
                                    v-if="row.status !== 'selesai'"
                                    :icon="Pencil"
                                    label="Edit"
                                    :href="stafPath(`/admin/pengadaan/${tanggalSaja(row.tanggal)}/${row.id}`)"
                                />
                                <ActionDropdownItem
                                    v-else
                                    :icon="Eye"
                                    label="Detail"
                                    :href="stafPath(`/admin/pengadaan/${tanggalSaja(row.tanggal)}/${row.id}`)"
                                />
                                <ActionDropdownItem
                                    v-if="row.status !== 'selesai'"
                                    :icon="Trash2"
                                    label="Hapus"
                                    variant="danger"
                                    @click="openDeleteDialog(row)"
                                />
                            </ActionDropdown>
                        </td>
                    </tr>
                </template>
            </DataTable>
        </div>

        <!-- Delete Confirmation -->
        <ConfirmDialog
            v-model:open="showDeleteDialog"
            title="Hapus Pengadaan?"
            :description="`Draft pengadaan tanggal ${formatTanggal(rowToDelete?.tanggal ?? '')} (periode ${rowToDelete?.periode}) beserta semua item di dalamnya akan dihapus permanen. Stok tidak berubah karena draft belum memengaruhi stok.`"
            confirm-label="Hapus"
            danger
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
