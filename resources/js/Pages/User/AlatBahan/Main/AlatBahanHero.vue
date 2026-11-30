<script setup lang="ts">
import { computed } from "vue";
import PageHero from "@/Components/Hero/PageHero.vue";
import { Box } from "lucide-vue-next";

const props = defineProps<{
    hasSurat: boolean;
}>();

const subtitle = computed(() => (props.hasSurat ? "Bebas laboratorium sudah difinalisasi." : "Pilih barang untuk diajukan peminjamannya."));
</script>

<template>
    <PageHero :icon="Box" title="Ajukan Peminjaman Alat & Bahan" :subtitle="subtitle">
        <template #actions>
            <slot name="actions" />
        </template>
    </PageHero>
</template>
