<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import LandingLayout from "@/Layouts/LandingLayouts/index.vue";
import type {
    BeritaPublik,
    FooterPublik,
    HeroFotoPublik,
    LabPublik,
    PanduanPublik,
    PengaturanMap,
    StrukturPublik,
    TentangPublik,
} from "@/types/informasiPublik";
import { computed } from "vue";
import HeroSection from "./sections/Hero.vue";
import TentangSection from "./sections/Tentang.vue";
import StrukturSection from "./sections/Struktur.vue";
import BeritaSection from "./sections/Berita.vue";
import LaboratoriumSection from "./sections/Laboratorium.vue";
import LayananSection from "./sections/Layanan.vue";

const props = defineProps<{
    pengaturan: PengaturanMap;
    heroFotos: HeroFotoPublik[];
    beritaTerbaru: BeritaPublik[];
    struktur: StrukturPublik[];
    laboratoriums: LabPublik[];
    panduan: PanduanPublik[];
    tentang: TentangPublik;
    footer: FooterPublik;
}>();

const fotoHeroPertama = computed(() => props.heroFotos[0]?.url ?? null);
</script>

<template>
    <Head title="Beranda">
        <link
            v-if="fotoHeroPertama"
            rel="preload"
            as="image"
            :href="fotoHeroPertama"
            fetchpriority="high"
        >
    </Head>

    <LandingLayout :panduan="props.panduan" :footer="props.footer">
        <HeroSection :hero-fotos="props.heroFotos" />
        <TentangSection :tentang="props.tentang" />
        <StrukturSection :items="props.struktur" />
        <BeritaSection :items="props.beritaTerbaru" />
        <LaboratoriumSection :items="props.laboratoriums" />
        <LayananSection :pengaturan="props.pengaturan" />
    </LandingLayout>
</template>
