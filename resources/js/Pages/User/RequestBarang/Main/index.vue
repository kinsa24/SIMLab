<script setup lang="ts">
import UserLayout from "@/Layouts/UserLayouts/index.vue";
import { Head } from "@inertiajs/vue3";
import PageHero from "@/Components/Hero/PageHero.vue";
import InfoBox from "@/Components/Card/InfoBox.vue";
import FormRequest from "../FormRequest.vue";
import RiwayatTable from "../RiwayatTable.vue";
import type { RequestBarang } from "@/types/models";
import type { OpsiJenis, OpsiKebutuhan } from "../composables/useRequestBarang";

defineProps<{
    requests: RequestBarang[];
    jenisOptions: OpsiJenis[];
    kebutuhanOptions: OpsiKebutuhan[];
}>();
</script>

<template>
    <UserLayout>
        <Head title="Usulan Barang" />

        <div class="font-sans space-y-6">
            <PageHero
                title="Usulan Barang"
                subtitle="Usulkan barang yang belum tersedia di katalog peminjaman."
                variant="compact"
            />

            <InfoBox
                judul="Informasi"
                pesan="Menu ini digunakan untuk mengusulkan barang yang belum tersedia di katalog peminjaman. Usulan Anda akan ditinjau oleh Admin untuk dipertimbangkan sebagai bahan pengadaan."
            />

            <FormRequest :jenis-options="jenisOptions" :kebutuhan-options="kebutuhanOptions" />

            <RiwayatTable :requests="requests" />
        </div>
    </UserLayout>
</template>
