<script setup lang="ts">
import { computed, toRef } from "vue";
import AdminLayout from "@/Layouts/AdminLayouts/index.vue";
import { Head, Link } from "@inertiajs/vue3";
import SearchBar from "@/Components/Search/SearchBar.vue";
import FilterDropdown from "@/Components/Select/FilterDropdown.vue";
import DataTable from "@/Components/Table/DataTable.vue";
import Dropdown from "@/Components/Dropdown/Dropdown.vue";
import ConfirmDialog from "@/Components/Modal/ConfirmDialog.vue";
import StatusBadge from "@/Components/Badge/StatusBadge.vue";
import { Ban, Check, Eye, History, MoreVertical, PackageCheck, Printer, X } from "lucide-vue-next";
import PageHero from "@/Components/Hero/PageHero.vue";
import HeroButton from "@/Components/Button/HeroButton.vue";
import { usePeminjamanIndex } from "../composables/usePeminjamanIndex";
import { isTerlambat, peminjamanTujuanLabel, rolePeminjamLabel, tanggalPinjamSudahLewat } from "@/composables/usePeminjaman";
import DetailModal from "./DetailModal.vue";
import type { Peminjaman, PaginatorMeta } from "@/types/models";

const props = defineProps<{
    peminjamans: Peminjaman[];
    peminjamanMeta: PaginatorMeta;
}>();

function printFormulir(id: number) {
    window.open(stafPath(`/admin/peminjaman/${id}/formulir/print`), "_blank", "noopener");
}

const {
    search,
    filterStatus,
    statusOptions,
    rows,
    currentPage,
    totalPages,
    total,
    perPage,
    goToPage,
    loading,
    formatTanggal,

    rowToProcess,

    selectedRow,
    showDetail,
    openDetail,
    closeDetail,

    canSerahkan,
    showSerahkanDialog,
    serahkanLoading,
    openSerahkanDialog,
    confirmSerahkan,

    canBatalkan,
    showBatalkanDialog,
    batalkanLoading,
    openBatalkanDialog,
    confirmBatalkan,

    showApproveDialog,
    approving,
    openApproveDialog,
    confirmApprove,

    rejectForm,
    showRejectDialog,
    rejecting,
    openRejectDialog,
    submitReject,
} = usePeminjamanIndex(toRef(props, "peminjamans"), toRef(props, "peminjamanMeta"));

// Pesan konfirmasi pembatalan menyesuaikan apakah tanggal pengambilan sudah lewat.
const batalkanDescription = computed(() => {
    const nama = rowToProcess.value?.user?.nama_lengkap ?? "peminjam ini";

    if (rowToProcess.value && tanggalPinjamSudahLewat(rowToProcess.value)) {
        return `Pengajuan dari ${nama} akan dibatalkan karena barang tidak diambil sampai tanggal pengambilan lewat. Status menjadi Dibatalkan.`;
    }

    return `Pengajuan dari ${nama} akan dibatalkan sebelum tanggal pengambilan. Status menjadi Dibatalkan.`;
});
</script>

<template>
    <Head title="Peminjaman" />

    <AdminLayout>
        <div class="font-sans space-y-6">
            <PageHero breadcrumb="Peminjaman" title="Peminjaman" subtitle="Kelola pengajuan peminjaman barang dari pengguna.">
                <template #actions>
                    <HeroButton :as="Link" :href="stafPath('/admin/peminjaman/riwayat')">
                        <History class="size-4" />
                        Riwayat
                    </HeroButton>
                </template>
            </PageHero>

            <!-- Content -->
            <DataTable
                :columns="[
                    { label: 'No', align: 'left', width: '6%' },
                    { label: 'Nama', align: 'left', width: '22%' },
                    { label: 'Role', align: 'left', width: '12%' },
                    { label: 'Tujuan', align: 'left', width: '12%' },
                    { label: 'Jumlah', align: 'left', width: '11%' },
                    { label: 'Tgl Pinjam', align: 'left', width: '13%' },
                    { label: 'Status', align: 'center', width: '16%' },
                    { label: 'Aksi', align: 'right', width: '8%' },
                ]"
                :total="total"
                :current-page="currentPage"
                :total-pages="totalPages"
                :per-page="perPage"
                :loading="loading"
                empty-text="Belum ada pengajuan peminjaman."
                filtered-empty-text="Tidak ada peminjaman yang cocok."
                :is-filtered="!!search || !!filterStatus"
                @update:current-page="goToPage"
            >
                <!-- Filter -->
                <template #filters>
                    <div class="flex w-full flex-row flex-nowrap items-center gap-3">
                        <div class="min-w-0 flex-1 sm:max-w-sm">
                            <SearchBar v-model="search" stretch placeholder="Cari nama peminjam, NIM/NIP..." />
                        </div>

                        <FilterDropdown v-model="filterStatus" :options="statusOptions" placeholder="Semua Status" class="shrink-0" />
                    </div>
                </template>

                <template #body="{ offset }">
                    <tr v-for="(row, index) in rows" :key="row.id">
                        <td class="!text-left">{{ offset + index + 1 }}</td>

                        <td class="!text-left !text-gray-800 dark:!text-white/90">
                            <span class="block leading-tight">{{ row.user?.nama_lengkap }}</span>
                            <span class="block text-[11px] leading-none font-normal text-gray-500 dark:text-gray-400">
                                {{ row.user?.identifier }}
                            </span>
                        </td>

                        <td class="!text-left">{{ rolePeminjamLabel(row.user?.role) }}</td>

                        <td class="!text-left">
                            {{ peminjamanTujuanLabel(row.tujuan) }}
                        </td>

                        <td class="!text-left">{{ row.jumlah_item }} barang</td>

                        <td class="!text-left">{{ formatTanggal(row.tanggal_pinjam) }}</td>

                        <td class="!text-center">
                            <StatusBadge :status="row.status" :terlambat="isTerlambat(row)" />
                        </td>

                        <td class="!whitespace-nowrap !text-right">
                            <Dropdown align="right" width="48" close-on-click fixed>
                                <template #trigger>
                                    <button
                                        type="button"
                                        title="Aksi"
                                        class="inline-flex items-center justify-center rounded-lg border border-gray-200 p-2 text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
                                    >
                                        <MoreVertical class="h-4 w-4" />
                                    </button>
                                </template>

                                <template #content>
                                    <button
                                        type="button"
                                        @click="openDetail(row)"
                                        class="flex w-full items-center gap-2.5 px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800"
                                    >
                                        <Eye class="h-4 w-4 text-gray-400" />
                                        Detail
                                    </button>

                                    <button
                                        type="button"
                                        @click="printFormulir(row.id)"
                                        class="flex w-full items-center gap-2.5 px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800"
                                    >
                                        <Printer class="h-4 w-4 text-gray-400" />
                                        Print
                                    </button>

                                    <button
                                        v-if="row.status === 'menunggu'"
                                        type="button"
                                        :disabled="tanggalPinjamSudahLewat(row)"
                                        :title="
                                            tanggalPinjamSudahLewat(row)
                                                ? 'Tanggal pinjam sudah lewat. Minta peminjam mengubah tanggal.'
                                                : undefined
                                        "
                                        @click="openApproveDialog(row)"
                                        class="flex w-full items-center gap-2.5 px-4 py-2 text-sm text-emerald-700 hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-transparent dark:text-emerald-400 dark:hover:bg-gray-800 dark:disabled:hover:bg-transparent"
                                    >
                                        <Check class="h-4 w-4 text-emerald-500" />
                                        Approve
                                    </button>

                                    <button
                                        v-if="canSerahkan(row)"
                                        type="button"
                                        @click="openSerahkanDialog(row)"
                                        class="flex w-full items-center gap-2.5 px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800"
                                    >
                                        <PackageCheck class="h-4 w-4 text-blue-500" />
                                        Serahkan
                                    </button>

                                    <button
                                        v-if="canBatalkan(row)"
                                        type="button"
                                        @click="openBatalkanDialog(row)"
                                        class="flex w-full items-center gap-2.5 px-4 py-2 text-sm text-red-600 hover:bg-gray-100 dark:text-red-400 dark:hover:bg-gray-800"
                                    >
                                        <Ban class="h-4 w-4 text-red-600 dark:text-red-400" />
                                        Batalkan
                                    </button>

                                    <button
                                        v-if="row.status === 'menunggu'"
                                        type="button"
                                        @click="openRejectDialog(row)"
                                        class="flex w-full items-center gap-2.5 px-4 py-2 text-sm text-red-600 hover:bg-gray-100 dark:text-red-400 dark:hover:bg-gray-800"
                                    >
                                        <X class="h-4 w-4 text-red-600 dark:text-red-400" />
                                        Tolak
                                    </button>
                                </template>
                            </Dropdown>
                        </td>
                    </tr>
                </template>
            </DataTable>
        </div>

        <!-- Modal Detail (read-only) -->
        <DetailModal
            :open="showDetail"
            :row="selectedRow"
            :can-approve="!!selectedRow && selectedRow.status === 'menunggu' && !tanggalPinjamSudahLewat(selectedRow)"
            :approving="approving"
            :can-reject="!!selectedRow && selectedRow.status === 'menunggu'"
            :rejecting="rejecting"
            :can-serahkan="!!selectedRow && canSerahkan(selectedRow)"
            :serahkan-loading="serahkanLoading"
            :can-batalkan="!!selectedRow && canBatalkan(selectedRow)"
            :batalkan-loading="batalkanLoading"
            @close="closeDetail"
            @approve="selectedRow && openApproveDialog(selectedRow)"
            @reject="selectedRow && openRejectDialog(selectedRow)"
            @serahkan="selectedRow && openSerahkanDialog(selectedRow)"
            @batalkan="selectedRow && openBatalkanDialog(selectedRow)"
        />

        <!-- Dialog Setujui -->
        <ConfirmDialog
            v-model:open="showApproveDialog"
            title="Approve Pengajuan?"
            :description="`Pengajuan dari ${rowToProcess?.user?.nama_lengkap} akan disetujui, lalu barang dapat diserahkan.`"
            confirm-label="Ya, Approve"
            :loading="approving"
            loading-label="Memproses..."
            @confirm="confirmApprove"
        />

        <!-- Dialog Tolak -->
        <ConfirmDialog
            v-model:open="showRejectDialog"
            title="Tolak Pengajuan?"
            :description="`Tuliskan alasan penolakan untuk ${rowToProcess?.user?.nama_lengkap}.`"
            confirm-label="Ya, Tolak"
            danger
            :loading="rejecting"
            loading-label="Memproses..."
            @confirm="submitReject"
        >
            <div>
                <textarea
                    v-model="rejectForm.catatan_penolakan"
                    rows="3"
                    placeholder="Alasan penolakan..."
                    class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                />
                <p v-if="rejectForm.errors.catatan_penolakan" class="mt-2 text-xs text-red-600 dark:text-red-400">
                    {{ rejectForm.errors.catatan_penolakan }}
                </p>
            </div>
        </ConfirmDialog>

        <!-- Dialog Penyerahan -->
        <ConfirmDialog
            v-model:open="showSerahkanDialog"
            title="Serahkan Barang?"
            :description="`Semua barang pada pengajuan dari ${rowToProcess?.user?.nama_lengkap} akan ditandai sudah diserahkan dan stok master barang akan dikurangi.`"
            confirm-label="Ya, Serahkan"
            :loading="serahkanLoading"
            loading-label="Memproses..."
            @confirm="confirmSerahkan"
        />

        <!-- Dialog Batalkan -->
        <ConfirmDialog
            v-model:open="showBatalkanDialog"
            title="Batalkan Pengajuan?"
            :description="batalkanDescription"
            confirm-label="Ya, Batalkan"
            danger
            :loading="batalkanLoading"
            loading-label="Memproses..."
            @confirm="confirmBatalkan"
        />
    </AdminLayout>
</template>
