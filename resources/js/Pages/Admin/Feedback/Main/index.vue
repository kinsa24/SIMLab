<script setup lang="ts">
import { toRef } from "vue";
import AdminLayout from "@/Layouts/AdminLayouts/index.vue";
import { Head, router } from "@inertiajs/vue3";
import ConfirmDialog from "@/Components/Modal/ConfirmDialog.vue";
import HeroButton from "@/Components/Button/HeroButton.vue";
import PageHero from "@/Components/Hero/PageHero.vue";
import { Plus } from "lucide-vue-next";
import FaqIcon from "@/Components/Icons/FaqIcon.vue";
import { useFeedback } from "../composables/useFeedback";
import { useFeedbackKategori } from "../composables/useFeedbackKategori";
import TabNav from "./TabNav.vue";
import FeedbackStatCards from "./FeedbackStatCards.vue";
import RekapKategori from "./RekapKategori.vue";
import FeedbackTable from "./FeedbackTable.vue";
import KategoriTable from "../Kategori/KategoriTable.vue";
import CreateEditKategori from "../Kategori/CreateEditKategori.vue";
import type {
    Feedback,
    FeedbackKategori,
    FeedbackRekap,
    FeedbackStatistik,
    PaginatorMeta,
} from "@/types/models";

const props = defineProps<{
    feedbacks: Feedback[];
    feedbackMeta: PaginatorMeta;
    kategoriList: FeedbackKategori[];
    kategoriMeta: PaginatorMeta;
    kategoriAll: FeedbackKategori[];
    statistik: FeedbackStatistik;
    rekap: FeedbackRekap[];
    ratingOptions: { value: number; label: string }[];
}>();

const {
    activeTab,
    setActiveTab,
    search,
    filterKategori,
    kategoriOptions,
    rows,
    currentPage,
    totalPages,
    total,
    perPage,
    goToPage,
    loading,
} = useFeedback(toRef(props, "feedbacks"), toRef(props, "feedbackMeta"), toRef(props, "kategoriAll"));

const {
    kategoriSearch,
    kategoriRows,
    kategoriPage,
    kategoriTotalPages,
    kategoriTotal,
    kategoriPerPage,
    kategoriGoToPage,
    kategoriLoading,
    showKategoriModal,
    kategoriEditing,
    kategoriForm,
    openCreateKategori,
    openEditKategori,
    closeKategoriModal,
    submitKategori,
    showKategoriDeleteDialog,
    kategoriToDelete,
    openKategoriDeleteDialog,
    confirmKategoriDelete,
} = useFeedbackKategori(toRef(props, "kategoriList"), toRef(props, "kategoriMeta"));

/** Buka halaman kelola pertanyaan untuk satu kategori. */
function kelolaPertanyaan(kategori: FeedbackKategori): void {
    router.visit(stafPath(`/admin/feedback/kategori/${kategori.id}/pertanyaan`));
}
</script>

<template>
    <Head title="Feedback" />
    <AdminLayout>
        <div class="font-sans space-y-6">
            <PageHero
                breadcrumb="Feedback"
                title="Feedback"
                subtitle="Pantau kepuasan layanan laboratorium dari masukan mahasiswa dan dosen."
                :icon="FaqIcon"
            >
                <template #actions>
                    <HeroButton v-if="activeTab === 'kategori'" @click="openCreateKategori">
                        <Plus class="size-4" />Tambah Kategori
                    </HeroButton>
                </template>
            </PageHero>

            <TabNav :model-value="activeTab" @update:model-value="setActiveTab" />

            <!-- Tab: Feedback (read-only) -->
            <template v-if="activeTab === 'feedback'">
                <FeedbackStatCards :statistik="statistik" />

                <RekapKategori :rekap="rekap" />

                <FeedbackTable
                    v-model:search="search"
                    v-model:filter-kategori="filterKategori"
                    :rating-options="ratingOptions"
                    :kategori-options="kategoriOptions"
                    :rows="rows"
                    :total="total"
                    :current-page="currentPage"
                    :total-pages="totalPages"
                    :per-page="perPage"
                    :loading="loading"
                    @update:current-page="goToPage"
                />
            </template>

            <!-- Tab: Kategori (CRUD) -->
            <KategoriTable
                v-else
                v-model:search="kategoriSearch"
                :rows="kategoriRows"
                :total="kategoriTotal"
                :current-page="kategoriPage"
                :total-pages="kategoriTotalPages"
                :per-page="kategoriPerPage"
                :loading="kategoriLoading"
                @update:current-page="kategoriGoToPage"
                @edit="openEditKategori"
                @pertanyaan="kelolaPertanyaan"
                @delete="openKategoriDeleteDialog"
            />
        </div>

        <!-- Dialog Form Kategori -->
        <CreateEditKategori
            :open="showKategoriModal"
            :editing="kategoriEditing"
            :form="kategoriForm"
            @close="closeKategoriModal"
            @submit="submitKategori"
        />

        <!-- Dialog Hapus Kategori -->
        <ConfirmDialog
            v-model:open="showKategoriDeleteDialog"
            title="Hapus Kategori?"
            :description="`Kategori '${kategoriToDelete?.nama ?? ''}' akan dihapus permanen. Seluruh feedback dan pertanyaan pada kategori ini ikut terhapus.`"
            confirm-label="Hapus"
            danger
            @confirm="confirmKategoriDelete"
        />
    </AdminLayout>
</template>
