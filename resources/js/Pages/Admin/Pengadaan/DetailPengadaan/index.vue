<script setup lang="ts">
import { Head, router } from "@inertiajs/vue3";
import { ArrowLeft } from "lucide-vue-next";
import AdminLayout from "@/Layouts/AdminLayouts/index.vue";
import SecondaryButton from "@/Components/Button/SecondaryButton.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import type { Barang, Pengadaan } from "@/types/models";
import { formatTanggalWaktu } from "@/utils/date";
import PengadaanHero from "./PengadaanHero.vue";
import StatusBox from "./StatusBox.vue";
import PengadaanDialogs from "./PengadaanDialogs.vue";
import ItemsTable from "./ItemsTable.vue";
import AuditLabel from "@/Components/Audit/AuditLabel.vue";
import InfoFormCard from "../CreatePengadaan/InfoFormCard.vue";
import ItemsFormCard from "../CreatePengadaan/ItemsFormCard.vue";
import { useDetailPengadaan } from "../composables/useDetailPengadaan";
import { useEditDraft } from "../composables/useEditDraft";

const props = defineProps<{
    pengadaan: Pengadaan;
    barangs: Barang[];
}>();

const {
    search,
    filters,
    filterGroups,
    activeFilters,
    removeFilter,
    clearAllFilters,
    filteredItems,
    paginatedItems,
    currentPage,
    totalPages,
    perPage,
    goToPage,
    isSelesai,
    barangMasukCount,
    totalBarang,
    volume,
} = useDetailPengadaan(props.pengadaan);

const {
    form,
    barangOptions,
    satuanFor,
    addItemRow,
    removeItemRow,
    hasChanges,
    showDraftDialog,
    requestDraft,
    confirmDraft,
    showSaveDialog,
    requestSave,
    confirmSave,
    showLeaveDialog,
    confirmLeave,
    cancelLeave,
} = useEditDraft(props.pengadaan, props.barangs);
</script>

<template>
    <Head :title="isSelesai ? 'Detail Pengadaan' : 'Edit Pengadaan'" />

    <AdminLayout>
        <div class="font-sans space-y-6">
            <PengadaanHero :pengadaan="pengadaan" />

            <!-- Informasi Pengadaan: identitas + ringkasan barang (final), sumber dana tetap bisa diubah selama draft -->
            <InfoFormCard
                :mode="isSelesai ? 'view' : 'draft'"
                :tanggal="formatTanggalWaktu(pengadaan.tanggal)"
                v-model:periode="form.periode"
                :status="pengadaan.status"
                v-model:sumber="form.sumber"
                :total-barang="totalBarang"
                :volume="volume"
                :errors="form.errors"
            />

            <!-- Status: strip memanjang di atas tabel -->
            <StatusBox :pengadaan="pengadaan" />

            <!-- Draft: tabel item inline + tombol aksi -->
            <template v-if="!isSelesai">
                <ItemsFormCard
                    :form="form"
                    :barang-options="barangOptions"
                    :satuan-for="satuanFor"
                    @add-item-row="addItemRow"
                    @remove-item-row="removeItemRow"
                />

                <div class="flex items-center justify-between gap-3 sm:gap-6">
                    <SecondaryButton class="shrink-0 px-3 sm:px-4" @click="router.visit(stafPath('/admin/pengadaan'))">
                        <ArrowLeft class="size-4" />
                        Kembali
                    </SecondaryButton>

                    <div class="flex items-center gap-2 sm:gap-3">
                        <SecondaryButton
                            type="button"
                            :disabled="form.processing || !hasChanges"
                            class="shrink-0 whitespace-nowrap px-3 disabled:cursor-not-allowed disabled:opacity-50 sm:px-4"
                            @click="requestDraft"
                        >
                            {{ form.processing ? "Menyimpan..." : "Simpan Draft" }}
                        </SecondaryButton>

                        <PrimaryButton
                            type="button"
                            :disabled="form.processing"
                            :show-icon="true"
                            class="shrink-0 whitespace-nowrap bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] px-3 !text-white transition hover:brightness-110 disabled:cursor-not-allowed disabled:opacity-50 sm:px-4"
                            @click="requestSave"
                        >
                            {{ form.processing ? "Menyimpan..." : "Simpan & Selesai" }}
                        </PrimaryButton>
                    </div>
                </div>
            </template>

            <!-- Selesai: tabel read-only -->
            <template v-else>
                <ItemsTable
                    v-model:search="search"
                    v-model:filters="filters"
                    :rows="paginatedItems"
                    :total="filteredItems.length"
                    :current-page="currentPage"
                    :total-pages="totalPages"
                    :per-page="perPage"
                    :filter-groups="filterGroups"
                    :active-filters="activeFilters"
                    :barang-masuk-count="barangMasukCount"
                    :editable="false"
                    @update:current-page="goToPage"
                    @remove-filter="removeFilter"
                    @clear-all-filters="clearAllFilters"
                />

                <SecondaryButton class="w-fit px-3 sm:px-4" @click="router.visit(stafPath('/admin/pengadaan'))">
                    <ArrowLeft class="size-4" />
                    Kembali
                </SecondaryButton>
            </template>

            <AuditLabel tipe="pengadaans" :id="pengadaan.id" />
        </div>

        <PengadaanDialogs
            v-model:open-draft="showDraftDialog"
            v-model:open-save="showSaveDialog"
            v-model:open-leave="showLeaveDialog"
            :has-changes="hasChanges"
            @confirm-draft="confirmDraft"
            @confirm-save="confirmSave"
            @confirm-leave="confirmLeave"
            @cancel-leave="cancelLeave"
        />
    </AdminLayout>
</template>
