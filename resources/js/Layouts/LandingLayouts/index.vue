<script setup lang="ts">
import type { FooterPublik, PanduanPublik } from "@/types/informasiPublik";
import { useFlashToasts } from "@/composables/useFlashToasts";
import { TINGGI_NAVBAR } from "@/Components/Navbar/menu";
import LandingFooter from "./LandingFooter.vue";
import LandingNavbar from "./LandingNavbar.vue";

defineProps<{
    panduan?: PanduanPublik[];
    footer?: FooterPublik;
}>();

// Toast flash dari backend (redirect setelah logout, dsb.)
useFlashToasts();
</script>

<template>
    <div
        class="min-h-screen bg-[#F5F8FE] font-jakarta text-slate-900"
        :style="{ '--landing-navbar-height': `${TINGGI_NAVBAR}px` }"
    >
        <LandingNavbar :panduan="panduan ?? []" />

        <main>
            <slot />
        </main>

        <slot name="footer">
            <LandingFooter :footer="footer" />
        </slot>
    </div>
</template>
