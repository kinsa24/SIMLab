<script setup lang="ts">
import AdminLayout from "@/Layouts/AdminLayouts/index.vue";
import { Head, router } from "@inertiajs/vue3";
import HeroButton from "@/Components/Button/HeroButton.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import SecondaryButton from "@/Components/Button/SecondaryButton.vue";
import { ArrowLeft, LoaderCircle, Upload } from "lucide-vue-next";
import ConfirmDialog from "@/Components/Modal/ConfirmDialog.vue";
import PageHero from "@/Components/Hero/PageHero.vue";
import { useCreatePengadaan } from "../composables/useCreatePengadaan";
import InfoFormCard from "./InfoFormCard.vue";
import ItemsFormCard from "./ItemsFormCard.vue";
import type { Barang } from "@/types/models";
import { ref } from "vue";

const props = defineProps<{
    barangs: Barang[];
}>();

const fileInput = ref<HTMLInputElement | null>(null);

const {
    form,
    barangOptions,
    satuanFor,
    addItemRow,
    removeItemRow,
    hasData,
    showSaveDialog,
    pendingStatus,
    requestSubmit,
    confirmSubmit,
    cancelSubmit,
    importing,
    onFileChange,
    showLeaveDialog,
    confirmLeave,
    cancelLeave,
} = useCreatePengadaan(props.barangs);

const isDraft = () => pendingStatus.value === "draft";
</script>

<template>
    <Head title="Tambah Pengadaan" />

    <AdminLayout>
        <div class="font-sans space-y-6">
            <PageHero
                breadcrumb="Pengadaan › Tambah Pengadaan"
                :parent-href="stafPath('/admin/pengadaan')"
                title="Tambah Pengadaan"
                subtitle="Catat pengadaan barang yang diterima."
            >
                <template #actions>
                    <HeroButton :disabled="importing" class="disabled:cursor-not-allowed disabled:opacity-50" @click="fileInput?.click()">
                        <LoaderCircle v-if="importing" class="size-4 animate-spin" />
                        <Upload v-else class="size-4" />
                        {{ importing ? "Membaca..." : "Import" }}
                    </HeroButton>
                </template>
            </PageHero>

            <input ref="fileInput" type="file" accept=".xlsx,.xls,.csv" class="hidden" @change="onFileChange" />

            <form @submit.prevent="requestSubmit('selesai')" class="space-y-6">
                <!-- Informasi Pengadaan -->
                <InfoFormCard
                    v-model:tanggal="form.tanggal"
                    v-model:periode="form.periode"
                    v-model:sumber="form.sumber"
                    :errors="form.errors"
                />

                <!-- Daftar Barang -->
                <ItemsFormCard
                    :form="form"
                    :barang-options="barangOptions"
                    :satuan-for="satuanFor"
                    @add-item-row="addItemRow"
                    @remove-item-row="removeItemRow"
                />

                <!-- Tombol: pilih status saat create — selalu satu baris, tanpa wrap -->
                <div class="flex items-center justify-between gap-3 sm:gap-6">
                    <SecondaryButton class="shrink-0 px-3 sm:px-4" @click="router.visit(stafPath('/admin/pengadaan'))">
                        <ArrowLeft class="size-4" />
                        Kembali
                    </SecondaryButton>

                    <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                        <SecondaryButton
                            type="button"
                            :disabled="form.processing"
                            class="shrink-0 whitespace-nowrap px-3 disabled:cursor-not-allowed disabled:opacity-50 sm:px-4"
                            @click="requestSubmit('draft')"
                        >
                            <template v-if="form.processing && pendingStatus === 'draft'"> Menyimpan... </template>
                            <template v-else>
                                <span class="sm:hidden">Draft</span>
                                <span class="hidden sm:inline">Simpan Draft</span>
                            </template>
                        </SecondaryButton>

                        <PrimaryButton
                            type="submit"
                            :disabled="form.processing"
                            :show-icon="true"
                            class="shrink-0 whitespace-nowrap bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] px-3 !text-white transition hover:brightness-110 disabled:cursor-not-allowed disabled:opacity-50 sm:px-4"
                        >
                            <template v-if="form.processing && pendingStatus === 'selesai'"> Menyimpan... </template>
                            <template v-else>
                                <span class="sm:hidden">Selesai</span>
                                <span class="hidden sm:inline">Simpan &amp; Selesai</span>
                            </template>
                        </PrimaryButton>
                    </div>
                </div>
            </form>
        </div>

        <!-- Dialog Konfirmasi Simpan (Draft / Selesai) -->
        <ConfirmDialog
            v-model:open="showSaveDialog"
            :title="isDraft() ? 'Simpan sebagai Draft?' : 'Simpan & Selesaikan?'"
            :description="
                isDraft()
                    ? hasData
                        ? 'Pengadaan akan disimpan sebagai draft. Stok barang belum bertambah — bisa difinalkan nanti dari halaman detail.'
                        : 'Belum ada data barang yang dimasukkan. Tetap ingin menyimpan sebagai draft?'
                    : hasData
                      ? 'Pengadaan akan langsung diselesaikan: stok barang bertambah dan data terkunci permanen (tidak bisa diedit atau dihapus). Lanjutkan?'
                      : 'Belum ada data barang yang dimasukkan. Tetap ingin menyimpan dan menyelesaikan pengadaan?'
            "
            :confirm-label="isDraft() ? 'Ya, Simpan Draft' : 'Ya, Selesaikan'"
            :show-save-icon="true"
            @confirm="confirmSubmit"
            @cancel="cancelSubmit"
        />

        <!-- Dialog Konfirmasi Keluar -->
        <ConfirmDialog
            v-model:open="showLeaveDialog"
            title="Keluar dari halaman?"
            :description="
                hasData
                    ? 'Data pengadaan yang belum disimpan akan hilang. Yakin ingin meninggalkan halaman ini?'
                    : 'Belum ada data yang dimasukkan. Yakin ingin meninggalkan halaman ini?'
            "
            confirm-label="Ya, Keluar"
            @confirm="confirmLeave"
            @cancel="cancelLeave"
        />
    </AdminLayout>
</template>
