<script setup lang="ts">
import { computed } from "vue";
import { router } from "@inertiajs/vue3";
import IconMasuk from "@/Components/Icons/IconMasuk.vue";
import IconDaftar from "@/Components/Icons/IconDaftar.vue";

const props = defineProps<{ varian: "desktop" | "mobile" }>();

// Kelas tiap varian sama persis dengan navbar lama (hanya sudut tombol mobile jadi rounded-xl).
const kelasMasuk = computed(() =>
    props.varian === "desktop"
        ? "inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 !text-[14px] !leading-5 !font-medium whitespace-nowrap text-slate-800 transition-colors hover:bg-slate-50 2xl:px-4"
        : "inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50",
);

const kelasDaftar = computed(() =>
    props.varian === "desktop"
        ? "inline-flex items-center gap-1.5 rounded-xl bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] px-3.5 py-2.5 !text-[14px] !leading-5 !font-medium whitespace-nowrap text-white transition hover:brightness-110 2xl:px-4"
        : "inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] px-4 py-2 text-sm font-semibold text-white transition hover:brightness-110",
);
</script>

<template>
    <!-- Masuk: putih + border + ikon masuk (kiri) -->
    <button type="button" :class="kelasMasuk" @click="router.visit('/login')">
        <IconMasuk />
        Masuk
    </button>

    <!-- Daftar: biru tua + ikon user-plus (kanan) -->
    <button type="button" :class="kelasDaftar" @click="router.visit('/register')">
        <IconDaftar />
        Daftar
    </button>
</template>
