<script setup lang="ts">
import { ref } from "vue";
import { Link } from "@inertiajs/vue3";
import LogoSimLab from "@/Components/Icons/LogoSimLab.vue";
import NavMenuDesktop from "@/Components/Navbar/NavMenuDesktop.vue";
import MenuMobile from "@/Components/Navbar/MenuMobile.vue";
import TombolAutentikasi from "@/Components/Navbar/TombolAutentikasi.vue";
import { useNavigasiSection } from "@/composables/useNavigasiSection";
import type { PanduanPublik } from "@/types/informasiPublik";

defineProps<{
    panduan: PanduanPublik[];
}>();

const { diLanding, menuAktif, gulirKeSection } = useNavigasiSection();

const menuTerbuka = ref(false);

// Section dipilih dari menu: tutup menu mobile lalu gulir.
function pilihSection(event: MouseEvent, id: string) {
    // Biarkan perilaku bawaan untuk klik dengan modifier (buka tab baru, dll).
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
    }

    menuTerbuka.value = false;
    gulirKeSection(event, id);
}
</script>

<template>
    <header class="sticky top-0 z-40 border-b border-slate-200 bg-white/90 backdrop-blur">
        <!-- Bar utama: mobile = flex (logo kiri, hamburger kanan); lg+ = grid 3 zona (logo | menu tengah | tombol kanan) -->
        <div
            class="mx-auto flex h-20 w-full max-w-[96rem] items-center justify-between gap-4 px-4 lg:grid lg:grid-cols-[1fr_auto_1fr] 2xl:px-6"
        >
            <Link href="/" class="flex shrink-0 items-center justify-self-start lg:pl-10 xl:pl-14 2xl:pl-16">
                <LogoSimLab class="h-8 w-auto shrink-0 sm:h-9 lg:h-10 2xl:h-12" />
            </Link>

            <!-- Tengah: menu desktop (dengan dropdown Panduan) -->
            <NavMenuDesktop
                :menu-aktif="menuAktif"
                :panduan="panduan"
                :di-landing="diLanding"
                @pilih="pilihSection"
            />

            <div class="hidden items-center gap-2 justify-self-end lg:flex lg:pr-10 xl:pr-14 2xl:pr-16">
                <TombolAutentikasi varian="desktop" />
            </div>

            <button
                type="button"
                class="ml-auto inline-flex h-10 w-10 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100 lg:hidden"
                aria-label="Buka menu"
                :aria-expanded="menuTerbuka"
                @click="menuTerbuka = !menuTerbuka"
            >
                <svg v-if="!menuTerbuka" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
                <svg v-else class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" d="m6 6 12 12M18 6 6 18" />
                </svg>
            </button>
        </div>

        <MenuMobile
            :terbuka="menuTerbuka"
            :menu-aktif="menuAktif"
            :panduan="panduan"
            :di-landing="diLanding"
            @pilih="pilihSection"
            @tutup="menuTerbuka = false"
        />
    </header>
</template>
