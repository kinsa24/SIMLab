<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from "vue";
import type { PanduanPublik } from "@/types/informasiPublik";
import ItemPanduan from "./ItemPanduan.vue";

defineProps<{ panduan: PanduanPublik[] }>();

const panduanTerbuka = ref(false);
const elPanduan = ref<HTMLElement | null>(null);

// Tutup dropdown saat klik di luar area Panduan.
function tutupMenu(e: MouseEvent) {
    if (elPanduan.value && !elPanduan.value.contains(e.target as Node)) {
        panduanTerbuka.value = false;
    }
}

onMounted(() => {
    document.addEventListener("click", tutupMenu);
});

onBeforeUnmount(() => {
    document.removeEventListener("click", tutupMenu);
});
</script>

<template>
    <div ref="elPanduan" class="relative">
        <button
            type="button"
            class="flex items-center gap-1 px-3 py-2 !text-[14px] !leading-5 !font-medium whitespace-nowrap transition-colors hover:text-[#1E314E] 2xl:px-4"
            :class="panduanTerbuka ? 'text-[#1E314E]' : 'text-slate-600'"
            :aria-expanded="panduanTerbuka"
            @click="panduanTerbuka = !panduanTerbuka"
        >
            Panduan
            <svg
                class="h-4 w-4 transition-transform"
                :class="panduanTerbuka ? 'rotate-180' : ''"
                viewBox="0 0 20 20"
                fill="currentColor"
                aria-hidden="true"
            >
                <path
                    fill-rule="evenodd"
                    d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.02l3.71-3.79a.75.75 0 1 1 1.08 1.04l-4.25 4.34a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z"
                    clip-rule="evenodd"
                />
            </svg>
        </button>

        <!-- Lebar mengikuti isi (w-max) agar judul tidak terpotong dan badge tetap satu baris -->
        <div
            v-show="panduanTerbuka"
            class="absolute right-0 z-50 mt-2 w-max min-w-72 overflow-hidden rounded-lg border border-slate-200 bg-white p-1.5 shadow-lg"
        >
            <ItemPanduan
                v-for="item in panduan"
                :key="item.id"
                :item="item"
                varian="desktop"
                @pilih="panduanTerbuka = false"
            />
            <p v-if="panduan.length === 0" class="px-3 py-2.5 text-sm text-slate-400">Belum ada panduan.</p>
        </div>
    </div>
</template>
