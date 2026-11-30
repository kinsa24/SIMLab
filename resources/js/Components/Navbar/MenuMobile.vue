<script setup lang="ts">
import type { PanduanPublik } from "@/types/informasiPublik";
import { hrefSection, LABELS, SECTION_IDS } from "@/Components/Navbar/menu";
import ItemPanduan from "./ItemPanduan.vue";
import TombolAutentikasi from "./TombolAutentikasi.vue";

defineProps<{
    terbuka: boolean;
    menuAktif: string | null;
    panduan: PanduanPublik[];
    diLanding: boolean;
}>();

defineEmits<{ pilih: [event: MouseEvent, id: string]; tutup: [] }>();
</script>

<template>
    <div v-show="terbuka" class="border-t border-slate-200 bg-white py-2 lg:hidden">
        <nav class="flex flex-col px-4">
            <!-- Item menu mobile: aktif = teks navy tebal + garis kiri 3px -->
            <a
                v-for="id in SECTION_IDS"
                :key="id"
                :href="hrefSection(diLanding, id)"
                class="border-l-[3px] px-3 py-2.5 text-sm transition-colors duration-300"
                :class="
                    menuAktif === id
                        ? 'border-[#1E314E] font-semibold text-[#1E314E]'
                        : 'border-transparent text-slate-600 hover:text-[#1E314E]'
                "
                :aria-current="menuAktif === id ? 'location' : undefined"
                @click="$emit('pilih', $event, id)"
            >
                {{ LABELS[id] }}
            </a>

            <hr class="my-2 border-slate-200" />

            <template v-if="panduan.length > 0">
                <p class="px-3 pt-1 pb-1 text-xs font-semibold tracking-wide text-slate-400 uppercase">Panduan</p>
                <ItemPanduan
                    v-for="item in panduan"
                    :key="item.id"
                    :item="item"
                    varian="mobile"
                    @pilih="$emit('tutup')"
                />
            </template>

            <div class="flex items-center gap-2 px-3 py-3">
                <TombolAutentikasi varian="mobile" />
            </div>
        </nav>
    </div>
</template>
