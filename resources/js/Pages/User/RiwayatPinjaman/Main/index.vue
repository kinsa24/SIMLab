<script setup lang="ts">
import { computed, onUnmounted, ref } from "vue";
import UserLayout from "@/Layouts/UserLayouts/index.vue";
import { Head, router } from "@inertiajs/vue3";
import { Inbox } from "lucide-vue-next";
import PageHero from "@/Components/Hero/PageHero.vue";
import { useUserRoute } from "@/composables/useUserRoute";
import { useRiwayatPinjaman } from "../composables/useRiwayatPinjaman";
import DaftarPengajuan from "../DaftarPengajuan.vue";
import DetailPanel from "../DetailPanel.vue";
import type { Peminjaman, PaginatorMeta } from "@/types/models";

const props = defineProps<{
    peminjamans: Peminjaman[];
    riwayatMeta: PaginatorMeta;
}>();

const to = useUserRoute();

const { search, filteredRows, selectedLoan, hasSelectedLoan, selectLoan, currentPage, totalPages, goToPage } = useRiwayatPinjaman(props);

const DESKTOP_QUERY = "(min-width: 1024px)";
const isDesktop = ref(typeof window !== "undefined" && window.matchMedia(DESKTOP_QUERY).matches);
const mediaDesktop = typeof window !== "undefined" ? window.matchMedia(DESKTOP_QUERY) : null;

const syncIsDesktop = (event: MediaQueryListEvent) => {
    isDesktop.value = event.matches;
};

mediaDesktop?.addEventListener("change", syncIsDesktop);
onUnmounted(() => mediaDesktop?.removeEventListener("change", syncIsDesktop));

const selectedId = computed(() => (isDesktop.value ? (selectedLoan.value?.id ?? null) : null));

const showPanel = computed(() => isDesktop.value && hasSelectedLoan.value);

function pilihPengajuan(id: number) {
    if (isDesktop.value) {
        selectLoan(id);
        return;
    }

    router.visit(to("riwayat.show", id));
}
</script>

<template>
    <UserLayout>
        <Head title="Riwayat Pinjaman" />

        <div class="font-sans" :class="showPanel ? 'lg:space-y-6' : 'space-y-6'">
            <PageHero
                title="Riwayat Pinjaman"
                subtitle="Pantau status dan lihat detail setiap pengajuan peminjaman Anda."
                variant="compact"
                :overlap="showPanel"
                :hide-title="showPanel"
            />

            <div
                class="grid min-w-0 gap-5 lg:grid-cols-[minmax(0,20rem)_minmax(0,1fr)] lg:items-start"
                :class="showPanel ? 'relative z-10 -mt-16 lg:mt-0' : ''"
            >
                <div class="min-w-0">
                    <DaftarPengajuan
                        v-model:search="search"
                        :loans="filteredRows"
                        :selected-id="selectedId"
                        :current-page="currentPage"
                        :total-pages="totalPages"
                        @select="pilihPengajuan"
                        @page="goToPage"
                    />
                </div>

                <section class="hidden min-w-0 lg:block" aria-label="Detail peminjaman">
                    <DetailPanel v-if="selectedLoan" :peminjaman="selectedLoan" />

                    <div
                        v-else
                        class="flex flex-col items-center gap-2 rounded-lg border border-dashed border-gray-200 bg-white py-16 text-center text-xs text-gray-400 dark:border-gray-800 dark:bg-gray-900"
                    >
                        <Inbox class="h-8 w-8" aria-hidden="true" />
                        Belum ada pengajuan peminjaman.
                    </div>
                </section>
            </div>
        </div>
    </UserLayout>
</template>
