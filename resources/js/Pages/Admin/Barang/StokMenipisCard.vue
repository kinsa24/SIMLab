<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { TriangleAlert } from "lucide-vue-next";
import type { StokMenipis } from "@/types/models";

const props = defineProps<{
    stokMenipis: StokMenipis;
}>();

const ROTATE_INTERVAL = 5000;

const idx = ref(0);
const hovering = ref(false);
const focused = ref(false);
const reducedMotion = ref(false);

let timer: number | null = null;

const items = computed(() => props.stokMenipis.items);
const item = computed(() => items.value[idx.value]);
const canRotate = computed(() => items.value.length > 1 && !reducedMotion.value);

// Lebar segmen bar relatif terhadap keseluruhan baris barang di tabel barangs.
// Bila jumlah > 0 tapi gabungan < 2%, kedua segmen diskalakan faktor sama.
function segmentWidth(n: number): number {
    const { total_barang, jumlah } = props.stokMenipis;
    if (total_barang <= 0 || jumlah <= 0 || n <= 0) return 0;
    const combined = (jumlah / total_barang) * 100;
    const factor = combined < 2 ? 2 / combined : 1;
    return (n / total_barang) * 100 * factor;
}

// Persentase tiap bagian terhadap keseluruhan baris barang (dibulatkan ke
// integer, sama seperti persen() di useBarang.ts halaman Barang).
function share(n: number): string {
    const { total_barang } = props.stokMenipis;
    if (total_barang <= 0) return "0%";
    return `${Math.round((n / total_barang) * 100)}%`;
}

// Barang tersedia = stok di atas ambang menipis (total - habis - menipis).
const tersedia = computed(() => {
    const { total_barang, habis, menipis } = props.stokMenipis;
    return Math.max(0, total_barang - habis - menipis);
});

// Lebar segmen hijau = sisa bar setelah merah+kuning agar selalu berjumlah 100%.
function availableWidth(): number {
    const { total_barang, habis, menipis } = props.stokMenipis;
    if (total_barang <= 0) return 0;
    return Math.max(0, 100 - segmentWidth(habis) - segmentWidth(menipis));
}

function tick() {
    if (items.value.length === 0) return;
    idx.value = (idx.value + 1) % items.value.length;
}

function update() {
    const shouldRun = canRotate.value && !hovering.value && !focused.value && !document.hidden;

    if (shouldRun && timer === null) {
        timer = window.setInterval(tick, ROTATE_INTERVAL);
    } else if (!shouldRun && timer !== null) {
        window.clearInterval(timer);
        timer = null;
    }
}

function onMouseEnter() {
    hovering.value = true;
    update();
}

function onMouseLeave() {
    hovering.value = false;
    update();
}

function onFocusIn() {
    focused.value = true;
    update();
}

function onFocusOut(event: FocusEvent) {
    const root = event.currentTarget as HTMLElement;
    if (!root.contains(event.relatedTarget as Node | null)) {
        focused.value = false;
        update();
    }
}

function onVisibilityChange() {
    update();
}

onMounted(() => {
    reducedMotion.value = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    document.addEventListener("visibilitychange", onVisibilityChange);
    update();
});

onBeforeUnmount(() => {
    document.removeEventListener("visibilitychange", onVisibilityChange);
    if (timer !== null) {
        window.clearInterval(timer);
        timer = null;
    }
});

// Items berubah (mis. reload realtime): pertahankan posisi bila barang lama
// masih ada, kalau tidak kembali ke awal.
watch(items, (next, prev) => {
    const currentId = prev?.[idx.value]?.id;
    const pos = currentId === undefined ? -1 : next.findIndex((entry) => entry.id === currentId);
    idx.value = pos >= 0 ? pos : 0;
    update();
});
</script>

<template>
    <div
        class="flex h-full flex-col rounded-lg border border-gray-200 bg-white p-4 shadow-sm transition-shadow sm:p-5 dark:border-gray-800 dark:bg-gray-900"
        @mouseenter="onMouseEnter"
        @mouseleave="onMouseLeave"
        @focusin="onFocusIn"
        @focusout="onFocusOut"
    >
        <div class="flex items-center justify-between slide-right">
            <p class="text-sm sm:text-base font-semibold text-gray-800 dark:text-white/90">Status Stok</p>

            <div
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-500 dark:bg-amber-500/10 dark:text-amber-400"
            >
                <TriangleAlert class="h-5 w-5" />
            </div>
        </div>

        <!-- <p class="mt-1 text-base font-bold leading-tight text-gray-900 dark:text-white sm:text-lg lg:text-xl">
            {{ stokMenipis.habis }} Out - {{ stokMenipis.menipis }} Low
        </p> -->
        <div class="mt-3 flex h-1.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800 slide-right" style="animation-delay: 120ms">
            <div class="h-full bg-red-300 dark:bg-red-400/40" :style="{ width: `${segmentWidth(stokMenipis.habis)}%` }"></div>
            <div class="h-full bg-amber-300 dark:bg-amber-400/40" :style="{ width: `${segmentWidth(stokMenipis.menipis)}%` }"></div>
            <div class="h-full bg-green-300 dark:bg-green-400/40" :style="{ width: `${availableWidth()}%` }"></div>
        </div>

        <div class="mt-2 flex flex-wrap items-center gap-1 slide-right" style="animation-delay: 240ms">
            <template v-if="stokMenipis.jumlah > 0">
                <span
                    class="rounded-full bg-red-50 px-2 py-1 text-[9px] font-medium sm:text-[10px] whitespace-nowrap text-red-600 dark:bg-red-500/10 dark:text-red-400"
                >
                    {{ share(stokMenipis.habis) }} Out
                </span>
                <span
                    class="rounded-full bg-amber-50 px-2 py-1 text-[9px] font-medium sm:text-[10px] whitespace-nowrap text-amber-600 dark:bg-amber-500/10 dark:text-amber-400"
                >
                    {{ share(stokMenipis.menipis) }} Low
                </span>
            </template>
            <span
                class="rounded-full bg-green-50 px-2 py-1 text-[9px] font-medium sm:text-[10px] whitespace-nowrap text-green-600 dark:bg-green-500/10 dark:text-green-400"
            >
                {{ share(tersedia) }} Available
            </span>
        </div>
        <p v-if="stokMenipis.jumlah === 0" class="mt-2 text-sm text-gray-500 dark:text-gray-400 slide-right" style="animation-delay: 240ms">
            Semua stok aman
        </p>
        <!-- Area barang bergantian -->
        <!-- <div class="mt-4 border-t border-gray-100 pt-4 dark:border-gray-800" aria-live="off">
            <p class="sr-only">Ringkasan stok: {{ stokMenipis.habis }} barang habis, {{ stokMenipis.menipis }} barang menipis.</p>

            <div v-if="items.length === 0" class="flex min-h-[3.5rem] items-center">
                <p class="text-sm text-gray-400 dark:text-gray-500">Tidak ada barang yang perlu diisi ulang</p>
            </div>

            <div v-else class="flex min-h-[3.5rem] items-center gap-3">
                <span
                    class="shrink-0 rounded-full px-3 py-1.5 text-sm font-medium"
                    :class="
                        item.stok === 0
                            ? 'bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-400'
                            : 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400'
                    "
                >
                    {{ item.stok === 0 ? "Habis" : "Menipis" }}
                </span>

                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-gray-800 dark:text-white/90">
                        {{ item.nama_barang }}
                    </p>
                    <p class="truncate text-xs text-gray-400 dark:text-gray-500">
                        {{ item.laboratorium }} · stok {{ item.stok }} {{ item.satuan }}
                    </p>
                </div>

                <span v-if="items.length > 1" class="shrink-0 text-sm font-medium text-gray-500 dark:text-gray-400">
                    {{ idx + 1 }}/{{ items.length }}
                </span>
            </div>
        </div> -->
    </div>
</template>
