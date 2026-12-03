<script setup lang="ts">
import { computed, toRef } from "vue";
import AdminLayout from "@/Layouts/AdminLayouts/index.vue";
import { Head } from "@inertiajs/vue3";
import ConfirmDialog from "@/Components/Modal/ConfirmDialog.vue";
import HeroButton from "@/Components/Button/HeroButton.vue";
import PageHero from "@/Components/Hero/PageHero.vue";
import { Plus } from "lucide-vue-next";
import FaqIcon from "@/Components/Icons/FaqIcon.vue";
import { useFeedbackPertanyaan } from "./composables/useFeedbackPertanyaan";
import PertanyaanTable from "./PertanyaanTable.vue";
import CreateEditPertanyaan from "./CreateEditPertanyaan.vue";
import type { FeedbackPertanyaan } from "@/types/models";

const props = defineProps<{
    kategori: { id: number; nama: string };
    pertanyaans: FeedbackPertanyaan[];
}>();

const kategoriId = computed(() => props.kategori.id);
// Breadcrumb: Feedback -> tab Kategori -> halaman ini.
const breadcrumbLinks = [stafPath("/admin/feedback"), stafPath("/admin/feedback?tab=kategori")];

const {
    search,
    rows,
    showModal,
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
} = useFeedbackPertanyaan(kategoriId, toRef(props, "pertanyaans"));
</script>

<template>
    <Head :title="`Pertanyaan ${kategori.nama}`" />
    <AdminLayout>
        <div class="font-sans space-y-6">
            <PageHero
                breadcrumb="Feedback > Kategori > Kelola Pertanyaan"
                :breadcrumb-links="breadcrumbLinks"
                :title="kategori.nama"
                subtitle="Kelola pertanyaan penilaian untuk layanan ini. Pengguna menjawab tiap pertanyaan dengan skala Sangat Puas sampai Sangat Tidak Puas."
                :icon="FaqIcon"
            >
                <template #actions>
                    <HeroButton @click="openCreateModal">
                        <Plus class="size-4" />Tambah Pertanyaan
                    </HeroButton>
                </template>
            </PageHero>

            <PertanyaanTable
                v-model:search="search"
                :rows="rows"
                @edit="openEditModal"
                @delete="openDeleteDialog"
            />
        </div>

        <!-- Dialog Form Pertanyaan -->
        <CreateEditPertanyaan
            :open="showModal"
            :editing="editing"
            :form="form"
            @close="closeModal"
            @submit="submit"
        />

        <!-- Dialog Hapus Pertanyaan -->
        <ConfirmDialog
            v-model:open="showDeleteDialog"
            title="Hapus Pertanyaan?"
            :description="`Pertanyaan '${itemToDelete?.pertanyaan ?? ''}' akan dihapus. Jawaban yang sudah masuk tetap tersimpan di riwayat feedback.`"
            confirm-label="Hapus"
            danger
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>