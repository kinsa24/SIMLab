<script setup lang="ts">
import { toRef } from "vue";
import AdminLayout from "@/Layouts/AdminLayouts/index.vue";
import { Head } from "@inertiajs/vue3";
import SearchBar from "@/Components/Search/SearchBar.vue";
import DataTable from "@/Components/Table/DataTable.vue";
import ActionDropdown from "@/Components/Dropdown/ActionDropdown.vue";
import ActionDropdownItem from "@/Components/Dropdown/ActionDropdownItem.vue";
import ConfirmDialog from "@/Components/Modal/ConfirmDialog.vue";
import StatusBadge from "@/Components/Badge/StatusBadge.vue";
import PageHero from "@/Components/Hero/PageHero.vue";
import { Eye, Trash2 } from "lucide-vue-next";
import { usePeminjamanRiwayat } from "../composables/usePeminjamanRiwayat";
import { isTerlambat, rolePeminjamLabel } from "@/composables/usePeminjaman";
import { formatTanggalWaktu } from "@/utils/date";
import DetailModal from "./DetailModal.vue";
import type { Peminjaman, PaginatorMeta } from "@/types/models";

const props = defineProps<{
    riwayats: Peminjaman[];
    riwayatMeta: PaginatorMeta;
}>();

const {
    search,
    rows,
    currentPage,
    totalPages,
    total,
    perPage,
    goToPage,
    loading,
    selectedRow,
    showDetail,
    openDetail,
    closeDetail,
    showDeleteDialog,
    rowToDelete,
    deleting,
    openDeleteDialog,
    confirmDelete,

    modalItems,
    modalPaginatedItems,
    modalCurrentPage,
    modalTotalPages,
    modalPerPage,
    modalGoToPage,
} = usePeminjamanRiwayat(toRef(props, "riwayats"), toRef(props, "riwayatMeta"));
</script>

<template>
    <Head title="Riwayat Peminjaman" />

    <AdminLayout>
        <div class="font-sans space-y-6">
            <PageHero
                breadcrumb="Peminjaman › Riwayat"
                :parent-href="stafPath('/admin/peminjaman')"
                title="Riwayat Peminjaman"
                subtitle="Daftar peminjaman yang sudah selesai, ditolak, atau dibatalkan."
            />

            <!-- Content -->
            <DataTable
                :columns="[
                    { label: 'No', align: 'left', width: '6%' },
                    { label: 'Nama', align: 'left', width: '28%' },
                    { label: 'Role', align: 'left', width: '16%' },
                    { label: 'Kembali', align: 'left', width: '22%' },
                    { label: 'Status', align: 'center', width: '18%' },
                    { label: 'Aksi', align: 'right', width: '10%' },
                ]"
                :total="total"
                :current-page="currentPage"
                :total-pages="totalPages"
                :per-page="perPage"
                :loading="loading"
                empty-text="Belum ada riwayat peminjaman."
                filtered-empty-text="Tidak ada riwayat peminjaman yang cocok."
                :is-filtered="!!search"
                @update:current-page="goToPage"
            >
                <!-- Filter -->
                <template #filters>
                    <SearchBar v-model="search" placeholder="Cari nama peminjam, NIM/NIP..." />
                </template>

                <template #body="{ offset }">
                    <tr v-for="(row, index) in rows" :key="row.id">
                        <td class="!text-left">{{ offset + index + 1 }}</td>

                        <td class="!text-left !text-gray-800 dark:!text-white/90">
                            <span class="block leading-tight">{{ row.user?.nama_lengkap }}</span>
                            <span class="block text-[11px] leading-none font-normal text-gray-500 dark:text-gray-400">{{ row.user?.identifier }}</span>
                        </td>

                        <td class="!text-left">{{ rolePeminjamLabel(row.user?.role) }}</td>

                        <td class="!whitespace-nowrap !text-left">
                            {{ row.tanggal_pengembalian ? formatTanggalWaktu(row.tanggal_pengembalian) : "-" }}
                        </td>

                        <td class="!whitespace-nowrap !text-center">
                            <StatusBadge :status="row.status" :terlambat="isTerlambat(row)" />
                        </td>

                        <td class="!whitespace-nowrap !text-right">
                            <ActionDropdown>
                                <ActionDropdownItem :icon="Eye" label="Detail" @click="openDetail(row)" />
                                <ActionDropdownItem :icon="Trash2" label="Hapus" variant="danger" @click="openDeleteDialog(row)" />
                            </ActionDropdown>
                        </td>
                    </tr>
                </template>
            </DataTable>
        </div>

        <!-- Modal Detail (read-only) -->
        <DetailModal
            :open="showDetail"
            :row="selectedRow"
            :items="modalPaginatedItems"
            :total="modalItems.length"
            :current-page="modalCurrentPage"
            :total-pages="modalTotalPages"
            :per-page="modalPerPage"
            @close="closeDetail"
            @update:current-page="modalGoToPage"
        />

        <!-- Dialog Hapus Riwayat -->
        <ConfirmDialog
            v-model:open="showDeleteDialog"
            title="Hapus Riwayat?"
            :description="`Riwayat peminjaman dari ${rowToDelete?.user?.nama_lengkap} akan dihapus permanen beserta seluruh itemnya.`"
            confirm-label="Ya, Hapus"
            danger
            :loading="deleting"
            loading-label="Menghapus..."
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
