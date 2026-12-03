<script setup lang="ts">
import { ref, watch } from "vue";
import { Head } from "@inertiajs/vue3";
import AdminLayout from "@/Layouts/AdminLayouts/index.vue";
import type {
    BeritaAdmin,
    HeroFotoPublik,
    LaboratoriumLandingAdmin,
    PanduanAdmin,
    PengaturanMap,
    StrukturAdmin,
} from "@/types/informasiPublik";
import { JUDUL_TAB, TABS, type TabKey } from "./tabs";
import PengaturanTab from "./Pengaturan/Index.vue";
import TentangTab from "./Tentang/Index.vue";
import BeritaTab from "./Berita/index.vue";
import LaboratoriumTab from "./Laboratorium/index.vue";
import StrukturTab from "./StrukturOrganisasi/index.vue";
import PanduanTab from "./Panduan/index.vue";

const props = defineProps<{
    tabAwal: TabKey;
    pengaturan: PengaturanMap;
    heroFotos: HeroFotoPublik[];
    tentangGambarUrl: string | null;
    beritas: BeritaAdmin[];
    laboratoriumLandings: LaboratoriumLandingAdmin[];
    strukturOrganisasis: StrukturAdmin[];
    panduans: PanduanAdmin[];
}>();

const aktif = ref<TabKey>(props.tabAwal);

// Navigasi Inertia (mis. dari sidebar) dapat memakai ulang komponen ini;
// samakan tab aktif dengan tab dari path/query terbaru.
watch(
    () => props.tabAwal,
    (tab) => {
        aktif.value = tab;
    },
);

// Ganti tab di browser: tidak ada request, hanya sinkronkan URL agar
// refresh/bookmark tetap membuka tab yang sama.
function pilih(tab: TabKey): void {
    aktif.value = tab;

    const tujuan = TABS.find((t) => t.key === tab);

    if (tujuan) {
        window.history.replaceState(window.history.state, "", stafPath(tujuan.path));
    }
}
</script>

<template>
    <Head :title="JUDUL_TAB[aktif]" />

    <AdminLayout>
        <!-- Semua tab dimuat sekaligus dan hanya ditampilkan/disembunyikan,
             jadi pindah tab tidak memuat ulang data maupun menghapus isian. -->
        <PengaturanTab
            v-show="aktif === 'pengaturan'"
            :pengaturan="pengaturan"
            :hero-fotos="heroFotos"
            @pilih="pilih"
        />
        <TentangTab
            v-show="aktif === 'tentang'"
            :pengaturan="pengaturan"
            :tentang-gambar-url="tentangGambarUrl"
            @pilih="pilih"
        />
        <BeritaTab v-show="aktif === 'berita'" :beritas="beritas" @pilih="pilih" />
        <LaboratoriumTab
            v-show="aktif === 'laboratorium'"
            :laboratorium-landings="laboratoriumLandings"
            @pilih="pilih"
        />
        <StrukturTab v-show="aktif === 'struktur'" :struktur-organisasis="strukturOrganisasis" @pilih="pilih" />
        <PanduanTab v-show="aktif === 'panduan'" :panduans="panduans" @pilih="pilih" />
    </AdminLayout>
</template>
