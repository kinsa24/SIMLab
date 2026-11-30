<script setup lang="ts">
import { computed } from "vue";
import type { PanduanPublik } from "@/types/informasiPublik";

const props = defineProps<{
    item: PanduanPublik;
    varian: "desktop" | "mobile";
}>();

defineEmits<{ pilih: [] }>();

const punyaFile = computed(() => props.item.punya_file && !!props.item.url_file);

// Tautan & baris "Segera hadir" bergaya beda antara dropdown desktop dan menu mobile.
const kelasTautan = computed(() =>
    props.varian === "desktop"
        ? "flex items-center whitespace-nowrap rounded-md px-3 py-2.5 !text-[14px] !leading-5 text-slate-700 transition-colors hover:bg-slate-50 hover:text-[#1E314E]"
        : "flex items-center border-l-[3px] border-transparent px-3 py-2.5 text-sm text-slate-600 transition-colors hover:text-[#1E314E]",
);

const kelasKosong = computed(() =>
    props.varian === "desktop"
        ? "flex cursor-not-allowed items-center justify-between gap-6 rounded-md px-3 py-2.5 !text-[14px] !leading-5 text-slate-400"
        : "flex items-center justify-between gap-3 border-l-[3px] border-transparent px-3 py-2.5 text-sm text-slate-400",
);

const kelasJudul = computed(() => (props.varian === "mobile" ? "min-w-0 flex-1" : "whitespace-nowrap"));
</script>

<template>
    <a v-if="punyaFile" :href="item.url_file ?? undefined" :class="kelasTautan" @click="$emit('pilih')">
        {{ item.judul }}
    </a>
    <span v-else :class="kelasKosong">
        <span :class="kelasJudul">{{ item.judul }}</span>
        <span class="shrink-0 whitespace-nowrap rounded-md bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-500">
            Segera hadir
        </span>
    </span>
</template>
