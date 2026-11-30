<script setup lang="ts">
import { toRef } from "vue";
import type { PanduanPublik } from "@/types/informasiPublik";
import { useGarisAktif } from "@/composables/useGarisAktif";
import { hrefSection, LABELS, SECTION_IDS } from "@/Components/Navbar/menu";
import DropdownPanduan from "./DropdownPanduan.vue";

const props = defineProps<{
    menuAktif: string | null;
    panduan: PanduanPublik[];
    diLanding: boolean;
}>();

defineEmits<{ pilih: [event: MouseEvent, id: string] }>();

const { elNav, simpanElMenu, garis, siapAnimasi } = useGarisAktif(toRef(props, "menuAktif"));
</script>

<template>
    <nav ref="elNav" class="relative hidden items-center gap-0.5 justify-self-center lg:flex">
        <!-- Item menu: aktif = teks navy tebal -->
        <a
            v-for="id in SECTION_IDS"
            :key="id"
            :ref="(el) => simpanElMenu(el, id)"
            :href="hrefSection(diLanding, id)"
            class="px-3 py-2 !text-[14px] !leading-5 whitespace-nowrap transition-colors duration-300 2xl:px-4"
            :class="menuAktif === id ? '!font-semibold text-[#1E314E]' : '!font-medium text-slate-600 hover:text-[#1E314E]'"
            :aria-current="menuAktif === id ? 'location' : undefined"
            @click="$emit('pilih', $event, id)"
        >
            <!-- Teks tebal tersembunyi menjaga lebar menu agar tidak bergeser saat aktif -->
            <span class="grid text-center">
                <span class="col-start-1 row-start-1">{{ LABELS[id] }}</span>
                <span class="invisible col-start-1 row-start-1 font-semibold" aria-hidden="true">
                    {{ LABELS[id] }}
                </span>
            </span>
        </a>

        <!-- Garis bawah yang bergeser -->
        <span
            class="pointer-events-none absolute bottom-0 left-0 h-0.5 rounded-full bg-[#1E314E] motion-reduce:transition-none"
            :class="[
                siapAnimasi ? 'transition-[transform,width,opacity] duration-500 ease-[cubic-bezier(0.22,1,0.36,1)]' : '',
                garis.tampil ? 'opacity-100' : 'opacity-0',
            ]"
            :style="{ width: `${garis.lebar}px`, transform: `translateX(${garis.x}px)` }"
            aria-hidden="true"
        />

        <!-- Dropdown Panduan -->
        <DropdownPanduan :panduan="panduan" />
    </nav>
</template>
