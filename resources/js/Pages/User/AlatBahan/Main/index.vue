<script setup lang="ts">
import { ref, toRef, watch } from "vue";
import UserLayout from "@/Layouts/UserLayouts/index.vue";
import { Head, Link, router } from "@inertiajs/vue3";
import SearchBar from "@/Components/Search/SearchBar.vue";
import FilterPanel from "@/Components/Search/FilterPanel.vue";
import ActiveFilters from "@/Components/Search/ActiveFilters.vue";
import Pagination from "@/Components/Pagination/Pagination.vue";
import BarangDetailModal from "./BarangDetailModal.vue";
import AlatBahanHero from "./AlatBahanHero.vue";
import ViewToolbar from "./ViewToolbar.vue";
import ItemsGrid from "./ItemsGrid.vue";
import HeroButton from "@/Components/Button/HeroButton.vue";
import FloatingAjukanButton from "@/Components/Button/FloatingAjukanButton.vue";
import { Plus, ShieldCheck } from "lucide-vue-next";
import { useUserRoute } from "@/composables/useUserRoute";
import { useKeranjang } from "../composables/useKeranjang";
import { useAlatBahan } from "../composables/useAlatBahan";
import type { Barang, FilterGroup, PaginatorMeta } from "@/types/models";

const props = defineProps<{
    barangs: Barang[];
    barangMeta: PaginatorMeta;
    filterGroups: FilterGroup[];
    jumlahBarang: number;
    hasSurat: boolean;
}>();

const to = useUserRoute();
const { totalBarang, tambah, hapus, adaDiKeranjang } = useKeranjang();

// Salinan lokal agar stok dari event realtime bisa diganti tanpa memutasi
// props Inertia (props bersifat readonly). Data disegarkan lagi saat props
// berubah karena filter/pagination.
const barangsData = ref<Barang[]>(props.barangs.map((barang) => ({ ...barang })));

watch(
    () => props.barangs,
    (barangsBaru) => {
        barangsData.value = barangsBaru.map((barang) => ({ ...barang }));
    },
);

const {
    search,
    filters,
    filterGroups,
    activeFilters,
    removeFilter,
    clearAllFilters,
    totalTampil,
    paginatedBarangs,
    currentPage,
    totalPages,
    goToPage,
    showDetailModal,
    selectedDetail,
    openDetail,
} = useAlatBahan(barangsData, toRef(props, "barangMeta"), toRef(props, "filterGroups"), toRef(props, "jumlahBarang"));
</script>

<template>
    <UserLayout>
        <Head title="Ajukan Peminjaman Alat & Bahan" />

        <div class="space-y-6">
            <AlatBahanHero :has-surat="hasSurat">
                <template #actions>
                    <HeroButton v-if="!hasSurat" :as="Link" :href="to('peminjaman.create')">
                        <Plus class="size-4" />
                        Ajukan
                        <span
                            v-if="totalBarang > 0"
                            class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-[#1E314E] px-1.5 text-xs font-bold text-white"
                        >
                            {{ totalBarang }}
                        </span>
                    </HeroButton>
                </template>
            </AlatBahanHero>

            <div v-if="hasSurat" class="flex min-h-[50vh] flex-col items-center justify-center px-4 py-16 text-center">
                <div class="flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 dark:bg-emerald-900/30">
                    <ShieldCheck class="h-7 w-7 text-emerald-600 dark:text-emerald-400" />
                </div>
                <h2 class="mt-4 text-xl font-medium text-slate-900 dark:text-white sm:text-2xl">Bebas lab telah difinalisasi</h2>
                <p class="mt-2 max-w-md text-xs text-slate-500 dark:text-slate-400 sm:text-sm">
                    Kamu sudah bebas dari pinjaman. Pengajuan alat dan bahan tidak dapat dilakukan lagi.
                </p>
            </div>

            <template v-else>
                <!-- Filter dan hasil: jarak dirapatkan (6px) agar daftar hasil
                     dekat dengan baris filter, bukan terpisah jauh. -->
                <div class="space-y-1.5">
                    <!-- Filter -->
                    <div class="flex flex-wrap items-center gap-3">
                        <SearchBar v-model="search" stretch placeholder="Cari barang..." />
                        <FilterPanel class="ml-auto" :model-value="filters" :groups="filterGroups" @update:model-value="filters = $event" />
                    </div>

                    <ActiveFilters v-if="activeFilters.length" :filters="activeFilters" @remove="removeFilter" @clear-all="clearAllFilters" />

                    <ViewToolbar :shown-count="paginatedBarangs.length" :total-data="totalTampil" />

                    <ItemsGrid
                        :items="paginatedBarangs"
                        :empty="paginatedBarangs.length === 0"
                        :ada-di-keranjang="adaDiKeranjang"
                        @detail="openDetail"
                        @add="tambah"
                        @remove="hapus($event.id)"
                    />

                    <Pagination
                        class="sm:!justify-center sm:!gap-0"
                        :current-page="currentPage"
                        :total-pages="totalPages"
                        @update:current-page="goToPage"
                    />
                </div>
            </template>
        </div>

        <BarangDetailModal v-if="!hasSurat" v-model:open="showDetailModal" :barang="selectedDetail" />

        <!-- Tombol Ajukan mengambang: ikut layar saat scroll, arahkan ke halaman ajuan -->
        <FloatingAjukanButton
            :count="totalBarang"
            :visible="!hasSurat"
            @ajukan="router.visit(to('peminjaman.create'))"
        />
    </UserLayout>
</template>
