<script setup lang="ts">
import { ref } from "vue";
import AdminLayout from "@/Layouts/AdminLayouts/index.vue";
import { Head, Link } from "@inertiajs/vue3";
import { ArrowLeft, FilePen, Lock } from "lucide-vue-next";
import SecondaryButton from "@/Components/Button/SecondaryButton.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import { useStokOpnameDetail } from "../composables/useStokOpnameDetail";
import type { StokOpname } from "@/types/models";
import ConfirmDialog from "@/Components/Modal/ConfirmDialog.vue";
import StokOpnameHero from "./StokOpnameHero.vue";
import StatusBox from "./StatusBox.vue";
import TabNav from "../TabNav.vue";
import ItemsTable from "./ItemsTable.vue";
import ItemsTableBekas from "./ItemsTableBekas.vue";
import AuditLabel from "@/Components/Audit/AuditLabel.vue";

const props = defineProps<{
    opname: StokOpname;
    terpinjamBekasMap: Record<string, number>;
}>();

const kembaliHref = props.opname.kegiatan
    ? stafPath(`/admin/stok-opname/kegiatan/${props.opname.kegiatan.id}`)
    : stafPath("/admin/stok-opname");

const activeTab = ref<"pengadaan" | "bekas">("pengadaan");

const {
    editForm,
    filteredItems,
    bekasItems,
    bekasFilteredItems,
    bekasSearch,
    bekasHanyaSelisih,
    search,
    hanyaSelisih,
    filters,
    filterGroups,
    activeFilters,
    removeFilter,
    clearAllFilters,
    ringkasan,
    hasChanges,
    isSubmitting,
    showConfirmDialog,
    requestSubmit,
    confirmSubmit,
    isEditable,
    finalizing,
    showFinalizeDialog,
    requestFinalize,
    confirmFinalize,
    showLeaveDialog,
    confirmLeave,
    cancelLeave,
} = useStokOpnameDetail(props.opname, props.terpinjamBekasMap);
</script>

<template>
    <Head title="Detail Stok Opname" />

    <AdminLayout>
        <div class="font-sans space-y-6">
            <!-- Hero + ringkasan -->
            <StokOpnameHero :opname="opname" :ringkasan="ringkasan" />

            <!-- Status: strip memanjang di atas tabel -->
            <StatusBox :is-editable="isEditable" />

            <!-- Tab barang baru / barang sisa (selalu tampil) -->
            <TabNav v-model="activeTab" />

            <!-- Filter + Table (full width) -->
            <ItemsTable
                v-if="activeTab === 'pengadaan'"
                v-model:search="search"
                v-model:filters="filters"
                v-model:hanya-selisih="hanyaSelisih"
                :filtered-items="filteredItems"
                :edit-form="editForm"
                :filter-groups="filterGroups"
                :active-filters="activeFilters"
                :is-editable="isEditable"
                :tanggal-opname="editForm.tanggal_opname"
                :tanggal-error="editForm.errors.tanggal_opname"
                @update:tanggal-opname="editForm.tanggal_opname = $event"
                @remove-filter="removeFilter"
                @clear-all-filters="clearAllFilters"
            />

            <ItemsTableBekas
                v-else
                v-model:search="bekasSearch"
                v-model:hanya-selisih="bekasHanyaSelisih"
                :filtered-items="bekasFilteredItems"
                :edit-form="editForm"
                :is-editable="isEditable"
                :total="bekasItems.length"
            />

            <!-- Tombol Kembali + Aksi -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <Link
                    :href="kembaliHref"
                    aria-label="Kembali"
                    class="inline-flex items-center gap-1.5 rounded-md bg-gray-200 px-3 py-2 text-xs font-semibold text-gray-700 transition duration-150 hover:bg-gray-300 sm:px-4 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700"
                >
                    <ArrowLeft class="h-4 w-4" />
                    <span class="hidden sm:inline">Kembali</span>
                </Link>

                <div v-if="isEditable" class="flex items-center gap-3">
                    <SecondaryButton
                        :disabled="isSubmitting || !hasChanges"
                        @click="requestSubmit"
                    >
                        <FilePen class="size-3.5 shrink-0" aria-hidden="true" />
                        {{ isSubmitting ? "Menyimpan..." : "Simpan Perubahan" }}
                    </SecondaryButton>

                    <PrimaryButton
                        type="button"
                        :disabled="finalizing"
                        class="bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] !text-white transition hover:brightness-110"
                        @click="requestFinalize"
                    >
                        <Lock class="size-3.5 shrink-0" aria-hidden="true" />
                        {{ finalizing ? "Memfinalisasi..." : "Finalisasi" }}
                    </PrimaryButton>
                </div>
            </div>
        </div>

        <AuditLabel tipe="stok_opnames" :id="opname.id" />

        <!-- Dialog Konfirmasi Simpan -->
        <ConfirmDialog
            v-model:open="showConfirmDialog"
            title="Simpan Perubahan?"
            description="Perubahan stok fisik barang baru dan bekas pada opname yang masih berjalan akan disimpan. Stok master barang belum disesuaikan."
            confirm-label="Ya, Simpan"
            :show-save-icon="true"
            @confirm="confirmSubmit"
        />

        <!-- Dialog Konfirmasi Finalisasi -->
        <ConfirmDialog
            v-model:open="showFinalizeDialog"
            title="Selesai Opname?"
            description="Opname akan difinalisasi. Stok sistem barang baru dan stok bekas alat akan disesuaikan mengikuti stok fisik. Tindakan ini tidak dapat dibatalkan."
            confirm-label="Ya, Selesai"
            @confirm="confirmFinalize"
        />

        <!-- Dialog Konfirmasi Keluar -->
        <ConfirmDialog
            v-model:open="showLeaveDialog"
            title="Keluar dari halaman?"
            description="Perubahan stok fisik (barang baru dan bekas) yang belum disimpan akan hilang. Yakin ingin meninggalkan halaman ini?"
            confirm-label="Ya, Keluar"
            cancel-label="Batal"
            @confirm="confirmLeave"
            @cancel="cancelLeave"
        />
    </AdminLayout>
</template>
