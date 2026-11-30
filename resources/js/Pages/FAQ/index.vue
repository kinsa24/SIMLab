<script setup lang="ts">
import { computed } from "vue";
import { Head, usePage } from "@inertiajs/vue3";
import UserLayout from "@/Layouts/UserLayouts/index.vue";
import AdminLayout from "@/Layouts/AdminLayouts/index.vue";
import PageHero from "@/Components/Hero/PageHero.vue";
import FaqList from "./FaqList.vue";
import ContactSection from "./ContactSection.vue";
import type { FaqPublicKategori } from "@/types/models";

const props = defineProps<{
    kategori: FaqPublicKategori[];
    kontakAdmin: { nomor: string; href: string } | null;
}>();

const page = usePage();
const role = computed(() => (page.props.auth as { user?: { role?: string } } | undefined)?.user?.role);
const isAdmin = computed(() => role.value === "admin");
</script>

<template>
    <component :is="isAdmin ? AdminLayout : UserLayout">
        <Head title="FAQ" />

        <!-- Hero -->
        <PageHero
            class="mb-10"
            title="Pertanyaan yang Sering Ditanyakan"
            subtitle="Temukan jawaban untuk pertanyaan yang sering diajukan seputar SIM Lab."
        />

        <FaqList :kategori="props.kategori" />

        <ContactSection :kontak-admin="props.kontakAdmin" />
    </component>
</template>
