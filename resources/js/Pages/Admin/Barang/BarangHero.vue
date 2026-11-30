<script setup lang="ts">
import PageHero from "@/Components/Hero/PageHero.vue";
import StatCard from "@/Components/Card/StatCard.vue";
import StokMenipisCard from "./StokMenipisCard.vue";
import { Package, PackagePlus, PackageCheck } from "lucide-vue-next";
import { computed } from "vue";
import type { BarangStats } from "./composables/useBarang";
import type { StokMenipis } from "@/types/models";

const props = defineProps<{
    stats: BarangStats;
    stokMenipis: StokMenipis;
}>();

const statCards = computed(
    () =>
        [
            { key: "total", label: "Total barang", icon: Package, tone: "blue", caption: "Semua laboratorium" },
            { key: "stok_baru", label: "Stok Barang Baru", icon: PackagePlus, tone: "indigo", caption: "Total unit baru" },
            { key: "stok_bekas", label: "Stok Barang Bekas", icon: PackageCheck, tone: "green", caption: "Total unit bekas" },
        ] as const,
);
</script>

<template>
    <!-- Hero + kartu statistik (card overlap tepi bawah hero sebagai pematas) -->
    <div>
        <PageHero
            breadcrumb="Master Data › Data Alat & Bahan"
            title="Data Alat & Bahan"
            variant="full"
        >
            <template #subtitle>
                Kelola alat dan bahan di seluruh laboratorium.
                <a
                    href="/templates/template-import-barang.xlsx"
                    download
                    class="text-teal-300 underline-offset-2 hover:underline"
                >Template .xlsx</a>
            </template>

            <template #actions>
                <slot name="actions" />
            </template>
        </PageHero>

        <div class="relative z-10 -mt-12 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            <StatCard
                v-for="card in statCards"
                :key="card.key"
                :label="card.label"
                :value="stats[card.key]"
                :icon="card.icon"
                :tone="card.tone"
                :caption="card.caption"
            />
            <StokMenipisCard :stok-menipis="stokMenipis" />
        </div>
    </div>
</template>
