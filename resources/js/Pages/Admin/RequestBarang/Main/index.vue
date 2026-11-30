<script setup lang="ts">
import { toRef } from "vue";
import AdminLayout from "@/Layouts/AdminLayouts/index.vue";
import { Head } from "@inertiajs/vue3";
import PageHero from "@/Components/Hero/PageHero.vue";
import SearchBar from "@/Components/Search/SearchBar.vue";
import FilterDropdown from "@/Components/Select/FilterDropdown.vue";
import DataTable from "@/Components/Table/DataTable.vue";
import RequestStatusBadge from "@/Components/Badge/RequestStatusBadge.vue";
import ActionDropdown from "@/Components/Dropdown/ActionDropdown.vue";
import ActionDropdownItem from "@/Components/Dropdown/ActionDropdownItem.vue";
import ConfirmDialog from "@/Components/Modal/ConfirmDialog.vue";
import { Check, Clock, Eye, PackageCheck, X } from "lucide-vue-next";
import DetailModal from "./DetailModal.vue";
import { useRequestBarangAdmin, type OpsiApi } from "../composables/useRequestBarangAdmin";
import type { PaginatorMeta, RequestBarang } from "@/types/models";

const props = defineProps<{
    requests: RequestBarang[];
    requestMeta: PaginatorMeta;
    statusOptions: OpsiApi[];
    kebutuhanOptions: OpsiApi[];
    jumlahMenunggu: number;
}>();

const {
    search,
    filterStatus,
    filterKebutuhan,
    statusOptions,
    kebutuhanOptions,
    kebutuhanLabel,
    rows,
    currentPage,
    totalPages,
    total,
    perPage,
    goToPage,
    loading,
    rolePeminjamLabel,

    detail,
    serupa,
    showDetail,
    detailLoading,
    detailError,
    openDetail,
    closeDetail,

    catatan,
    decisionError,
    approving,
    rejecting,
    markingTersedia,
    approve,
    reject,
    markTersedia,

    rowToProcess,
    showApproveDialog,
    showRejectDialog,
    showTersediaDialog,
    rejectCatatan,
    rejectError,
    openApproveDialog,
    confirmApprove,
    openRejectDialog,
    submitReject,
    openTersediaDialog,
    confirmTersedia,
} = useRequestBarangAdmin(toRef(props, "requests"), toRef(props, "requestMeta"), props.statusOptions, props.kebutuhanOptions);
</script>

<template>
    <Head title="Request Barang" />

    <AdminLayout>
        <div class="font-sans space-y-6">
            <PageHero
                breadcrumb="Request Barang"
                title="Request Barang"
                subtitle="Tinjau pengajuan barang yang belum ada di katalog. Fitur ini tidak mengubah stok."
            >
                <template #actions>
                    <span
                        v-if="jumlahMenunggu > 0"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-white/15 px-3 py-2 text-xs font-medium text-white ring-1 ring-inset ring-white/25"
                    >
                        <Clock class="size-3.5 shrink-0" aria-hidden="true" />
                        {{ jumlahMenunggu }} menunggu ditinjau
                    </span>
                </template>
            </PageHero>

            <!-- Content -->
            <DataTable
                :columns="[
                    { label: 'No', align: 'left', width: '4%' },
                    { label: 'Nama', align: 'left', width: '23%' },
                    { label: 'Barang', align: 'left', width: '26%' },
                    { label: 'Kebutuhan', align: 'left', width: '13%' },
                    { label: 'Jumlah', align: 'right', width: '8%' },
                    { label: 'Status', align: 'center', width: '16%' },
                    { label: 'Aksi', align: 'right', width: '10%' },
                ]"
                :total="total"
                :current-page="currentPage"
                :total-pages="totalPages"
                :per-page="perPage"
                :loading="loading"
                empty-text="Belum ada request barang."
                filtered-empty-text="Tidak ada request yang cocok."
                :is-filtered="!!search || !!filterStatus || !!filterKebutuhan"
                @update:current-page="goToPage"
            >
                <!-- Filter -->
                <template #filters>
                    <div class="flex w-full flex-row flex-nowrap items-center gap-3">
                        <div class="min-w-0 flex-1 sm:max-w-sm">
                            <SearchBar v-model="search" stretch placeholder="Cari nama barang..." />
                        </div>

                        <FilterDropdown v-model="filterStatus" :options="statusOptions" placeholder="Semua Status" class="shrink-0" />

                        <FilterDropdown
                            v-model="filterKebutuhan"
                            :options="kebutuhanOptions"
                            placeholder="Semua Kebutuhan"
                            class="shrink-0"
                        />
                    </div>
                </template>

                <template #body="{ offset }">
                    <tr v-for="(row, index) in rows" :key="row.id">
                        <td class="!text-left">{{ offset + index + 1 }}</td>

                        <td class="!text-left">
                            <div class="flex flex-col gap-0.5">
                                <span class="block leading-snug font-medium text-gray-800 dark:text-white/90">
                                    {{ row.user?.nama_lengkap ?? "-" }}
                                </span>
                                <span class="block text-[11px] leading-snug text-gray-500 dark:text-gray-400">
                                    {{ rolePeminjamLabel(row.user?.role) }}
                                </span>
                            </div>
                        </td>

                        <td class="!text-left">
                            <div class="flex flex-col gap-0.5">
                                <span class="block leading-snug">
                                    {{ row.nama_barang }}
                                </span>
                                <span class="block text-[11px] leading-snug text-gray-500 dark:text-gray-400">
                                    {{ row.jenis?.nama_jenis ?? "-" }}
                                </span>
                            </div>
                        </td>

                        <td class="!text-left">{{ kebutuhanLabel(row.kebutuhan) }}</td>

                        <td class="!text-center tabular-nums">{{ row.jumlah }}</td>

                        <td class="!text-center">
                            <RequestStatusBadge :status="row.status" />
                        </td>

                        <td class="!whitespace-nowrap !text-right">
                            <ActionDropdown>
                                <ActionDropdownItem :icon="Eye" label="Detail" @click="openDetail(row)" />

                                <ActionDropdownItem
                                    v-if="row.status === 'menunggu'"
                                    :icon="Check"
                                    label="Setujui"
                                    variant="primary"
                                    @click="openApproveDialog(row)"
                                />

                                <ActionDropdownItem
                                    v-if="row.status === 'menunggu'"
                                    :icon="PackageCheck"
                                    label="Tandai Tersedia"
                                    variant="primary"
                                    @click="openTersediaDialog(row)"
                                />

                                <ActionDropdownItem
                                    v-if="row.status === 'menunggu'"
                                    :icon="X"
                                    label="Tolak"
                                    variant="danger"
                                    @click="openRejectDialog(row)"
                                />
                            </ActionDropdown>
                        </td>
                    </tr>
                </template>
            </DataTable>
        </div>

        <!-- Modal Detail -->
        <DetailModal
            :open="showDetail"
            :detail="detail"
            :serupa="serupa"
            :loading="detailLoading"
            :error="detailError"
            v-model:catatan="catatan"
            :decision-error="decisionError"
            :approving="approving"
            :rejecting="rejecting"
            :marking-tersedia="markingTersedia"
            :kebutuhan-label="kebutuhanLabel"
            @close="closeDetail"
            @approve="approve"
            @reject="reject"
            @tersedia="markTersedia"
        />

        <!-- Aksi cepat: Setujui -->
        <ConfirmDialog
            v-model:open="showApproveDialog"
            title="Setujui request?"
            :description="`Request ${rowToProcess?.nama_barang ?? ''} akan disetujui. Catatan opsional.`"
            confirm-label="Ya, Setujui"
            :loading="approving"
            loading-label="Memproses..."
            @confirm="confirmApprove"
        />

        <!-- Aksi cepat: Tolak (wajib catatan) -->
        <ConfirmDialog
            v-model:open="showRejectDialog"
            title="Tolak request?"
            :description="`Tuliskan alasan penolakan untuk ${rowToProcess?.nama_barang ?? ''}.`"
            confirm-label="Ya, Tolak"
            danger
            :loading="rejecting"
            loading-label="Memproses..."
            @confirm="submitReject"
        >
            <div>
                <textarea
                    v-model="rejectCatatan"
                    rows="3"
                    placeholder="Alasan penolakan..."
                    class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                />
                <p v-if="rejectError" class="mt-2 text-xs text-red-600 dark:text-red-400">
                    {{ rejectError }}
                </p>
            </div>
        </ConfirmDialog>

        <!-- Aksi cepat: Tandai Tersedia -->
        <ConfirmDialog
            v-model:open="showTersediaDialog"
            title="Tandai request tersedia?"
            :description="`Request ${rowToProcess?.nama_barang ?? ''} akan ditandai sudah ada di katalog.`"
            confirm-label="Ya, Tandai Tersedia"
            :loading="markingTersedia"
            loading-label="Memproses..."
            @confirm="confirmTersedia"
        />
    </AdminLayout>
</template>
