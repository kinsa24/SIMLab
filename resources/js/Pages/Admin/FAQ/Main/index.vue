<script setup lang="ts">
import { toRef } from "vue";
import AdminLayout from "@/Layouts/AdminLayouts/index.vue";
import { Head } from "@inertiajs/vue3";
import ConfirmDialog from "@/Components/Modal/ConfirmDialog.vue";
import HeroButton from "@/Components/Button/HeroButton.vue";
import PageHero from "@/Components/Hero/PageHero.vue";
import { Plus } from "lucide-vue-next";
import FaqIcon from "@/Components/Icons/FaqIcon.vue";
import { useFaq } from "../composables/useFaq";
import { useFaqKategori } from "../composables/useFaqKategori";
import CreateEditFaq from "./CreateEditFaq.vue";
import CreateEditKategori from "../Kategori/CreateEditKategori.vue";
import TabNav from "./TabNav.vue";
import FaqTable from "./FaqTable.vue";
import KategoriTable from "../Kategori/KategoriTable.vue";
import KontakFaq from "./KontakFaq.vue";
import type { Faq, FaqKategori, PaginatorMeta } from "@/types/models";

const props = defineProps<{
    faqs: Faq[];
    faqMeta: PaginatorMeta;
    kategoriList: FaqKategori[];
    kategoriMeta: PaginatorMeta;
    kategoriAll: FaqKategori[];
    faqWaNomor: string | null;
}>();

const {
    activeTab,
    filterKategori,
    kategoriOptions,
    faqSearch,
    faqRows,
    faqPage,
    faqTotalPages,
    faqTotal,
    faqPerPage,
    faqGoToPage,
    faqLoading,
    showFaqModal,
    faqEditing,
    faqForm,
    openCreateFaq,
    openEditFaq,
    closeFaqModal,
    submitFaq,
    showFaqDeleteDialog,
    faqToDelete,
    openFaqDeleteDialog,
    confirmFaqDelete,
    toggleStatus,
} = useFaq(
    toRef(props, "faqs"),
    toRef(props, "faqMeta"),
    toRef(props, "kategoriAll"),
);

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
} = useFaqKategori(toRef(props, "kategoriList"), toRef(props, "kategoriMeta"));

const handleCreate = () => {
    if (activeTab.value === "faq") {
        openCreateFaq();
    } else {
        openCreateKategori();
    }
};
</script>

<template>
    <Head title="Kelola FAQ" />
    <AdminLayout>
        <div class="font-sans space-y-6">
            <PageHero
                breadcrumb="Kelola FAQ"
                title="Kelola FAQ"
                subtitle="Kelola pertanyaan yang sering ditanyakan oleh user."
                :icon="FaqIcon"
            >
                <template #actions>
                    <HeroButton v-if="activeTab !== 'kontak'" @click="handleCreate">
                        <Plus class="size-4" />{{ activeTab === "faq" ? "Create FAQ" : "Create Kategori" }}
                    </HeroButton>
                </template>
            </PageHero>

            <TabNav v-model="activeTab" />

            <!-- Tab: FAQ -->
            <FaqTable
                v-if="activeTab === 'faq'"
                v-model:search="faqSearch" v-model:filter-kategori="filterKategori"
                :kategori-options="kategoriOptions"
                :rows="faqRows"
                :total="faqTotal" :current-page="faqPage"
                :total-pages="faqTotalPages" :per-page="faqPerPage"
                :loading="faqLoading"
                @update:current-page="faqGoToPage"
                @edit="openEditFaq"
                @toggle="toggleStatus"
                @delete="openFaqDeleteDialog"
            />

            <!-- Tab: Kategori -->
            <KategoriTable
                v-else-if="activeTab === 'kategori'"
                v-model:search="kategoriSearch"
                :rows="kategoriRows"
                :total="kategoriTotal" :current-page="kategoriPage"
                :total-pages="kategoriTotalPages" :per-page="kategoriPerPage"
                :loading="kategoriLoading"
                @update:current-page="kategoriGoToPage"
                @edit="openEditKategori"
                @delete="openKategoriDeleteDialog"
            />

            <!-- Tab: Kontak -->
            <KontakFaq v-else :nomor="props.faqWaNomor" />
        </div>

        <!-- Dialog Form FAQ -->
        <CreateEditFaq
            :open="showFaqModal"
            :editing="faqEditing"
            :form="faqForm"
            :kategori-options="kategoriOptions"
            @close="closeFaqModal"
            @submit="submitFaq"
        />

        <!-- Dialog Form Kategori -->
        <CreateEditKategori
            :open="showKategoriModal"
            :editing="kategoriEditing"
            :form="kategoriForm"
            @close="closeKategoriModal"
            @submit="submitKategori"
        />

        <!-- Dialog Hapus FAQ -->
        <ConfirmDialog
            v-model:open="showFaqDeleteDialog"
            title="Hapus FAQ?"
            :description="`Pertanyaan '${faqToDelete?.pertanyaan ?? ''}' akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.`"
            confirm-label="Hapus"
            danger
            @confirm="confirmFaqDelete"
        />

        <!-- Dialog Hapus Kategori -->
        <ConfirmDialog
            v-model:open="showKategoriDeleteDialog"
            title="Hapus Kategori?"
            :description="`Kategori '${kategoriToDelete?.nama ?? ''}' akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.`"
            confirm-label="Hapus"
            danger
            @confirm="confirmKategoriDelete"
        />
    </AdminLayout>
</template>
