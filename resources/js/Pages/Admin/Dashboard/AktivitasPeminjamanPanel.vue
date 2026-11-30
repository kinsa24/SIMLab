<script setup lang="ts">
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import { ArrowRight } from "lucide-vue-next";
import type { AktivitasPeminjaman } from "@/types/models";
import { peminjamanTujuanLabel } from "@/composables/usePeminjaman";

const props = defineProps<{
    aktivitas: AktivitasPeminjaman[];
}>();

const jumlah = computed(() => props.aktivitas.length);

/** Inisial kapital: 1 kata → 2 huruf pertama; 2 kata → huruf tiap kata; >2 kata → kata pertama + terakhir. */
function inisial(nama: string): string {
    const kata = nama.trim().split(/\s+/).filter(Boolean);

    if (kata.length === 0) return "";
    if (kata.length === 1) return kata[0].slice(0, 2).toUpperCase();
    if (kata.length === 2) return (kata[0][0] + kata[1][0]).toUpperCase();

    return (kata[0][0] + kata[kata.length - 1][0]).toUpperCase();
}

/**
 * Label tahap (singkat, untuk pill) + kelas warna (latar + teks), dipakai
 * bersama oleh avatar dan pill tahap supaya warnanya selalu sama.
 */
const tahapConfig = {
    mengajukan: {
        label: "Mengajukan",
        kelas: "bg-amber-500/10 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400",
    },
    meminjam: {
        label: "Dipinjam",
        kelas: "bg-blue-500/10 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400",
    },
    pengembalian: {
        label: "Pengembalian",
        kelas: "bg-purple-500/10 text-purple-600 dark:bg-purple-500/15 dark:text-purple-400",
    },
    selesai: {
        label: "Selesai",
        kelas: "bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400",
    },
} as const;

function infoTahap(tahap: AktivitasPeminjaman["tahap"]) {
    return tahapConfig[tahap] ?? tahapConfig.mengajukan;
}

/** Warna label tujuan: penelitian biru, Praktikum hijau, Workshop oranye. Nilai lain jatuh ke abu netral. */
const tujuanKelas: Record<string, string> = {
    penelitian: "border-blue-500/30 bg-blue-500/10 text-blue-600 dark:border-blue-400/30 dark:bg-blue-500/15 dark:text-blue-400",
    praktikum: "border-emerald-500/30 bg-emerald-500/10 text-emerald-600 dark:border-emerald-400/30 dark:bg-emerald-500/15 dark:text-emerald-400",
    workshop: "border-amber-500/30 bg-amber-500/10 text-amber-600 dark:border-amber-400/30 dark:bg-amber-500/15 dark:text-amber-400",
};
const tujuanDefault = "border-gray-200 text-gray-500 dark:border-gray-700 dark:text-gray-400";

function kelasTujuan(tujuan: string): string {
    return tujuanKelas[tujuan] ?? tujuanDefault;
}
</script>

<template>
    <div
        class="flex flex-col rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900"
    >
        <!-- Header -->
        <div class="flex shrink-0 items-start justify-between gap-2">
            <div class="min-w-0">
                <p class="text-sm font-semibold text-gray-800 dark:text-white/90">Aktivitas Peminjam Terbaru</p>
                <p class="text-[11px] text-gray-400 dark:text-gray-500">{{ jumlah }} terbaru</p>
            </div>

            <Link
                v-if="jumlah > 0"
                :href="stafPath('/admin/peminjaman')"
                class="inline-flex shrink-0 items-center gap-1 text-[11px] font-medium text-blue-600 underline-offset-2 hover:underline dark:text-blue-400"
            >
                Lihat semua
                <ArrowRight class="h-3 w-3" />
            </Link>
        </div>

        <div class="aktivitas-scroll mt-2 -mr-3 min-h-0 flex-1 overflow-y-auto pr-3">
            <div
                v-for="item in aktivitas"
                :key="item.id"
                class="flex items-center gap-2.5 border-b border-gray-100 py-2 last:border-0 dark:border-gray-800"
            >
                <!-- Avatar inisial -->
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full" :class="infoTahap(item.tahap).kelas">
                    <span class="text-[11px] font-semibold">{{ inisial(item.nama) }}</span>
                </div>

                <!-- Nama + baris tahap/barang -->
                <div class="min-w-0 flex-1">
                    <div class="flex min-w-0 items-baseline gap-1">
                        <p class="truncate text-xs font-medium text-gray-800 dark:text-white/90">
                            {{ item.nama }}
                        </p>
                        <span class="shrink-0 text-[10px] text-gray-400 dark:text-gray-500">· {{ item.identifier }}</span>
                    </div>

                    <div class="mt-0.5 flex items-center gap-1.5">
                        <!-- Pill tahap berwarna -->
                        <span
                            class="shrink-0 rounded-full px-1.5 text-[10px] font-medium whitespace-nowrap"
                            :class="infoTahap(item.tahap).kelas"
                        >
                            {{ infoTahap(item.tahap).label }}
                        </span>

                        <!-- Nama barang pertama (dipotong) -->
                        <p
                            class="min-w-0 flex-1 truncate text-[11px] text-gray-500 dark:text-gray-400"
                            :title="item.semua_barang.join('\n')"
                        >
                            {{ item.barang_pertama }}
                        </p>

                        <span
                            v-if="item.barang_lain > 0"
                            class="shrink-0 rounded-full bg-gray-100 px-1.5 text-[10px] font-medium text-gray-500 dark:bg-white/10 dark:text-gray-300"
                        >
                            +{{ item.barang_lain }}
                        </span>
                    </div>
                </div>

                <!-- Waktu + tujuan -->
                <div class="shrink-0 text-right">
                    <p class="text-[10px] whitespace-nowrap text-gray-400 dark:text-gray-500">{{ item.waktu }}</p>

                    <span
                        v-if="item.tujuan"
                        class="mt-0.5 inline-block rounded-md border px-1.5 text-[10px] font-medium whitespace-nowrap"
                        :class="kelasTujuan(item.tujuan)"
                    >
                        {{ peminjamanTujuanLabel(item.tujuan) }}
                    </span>
                </div>
            </div>

            <!-- Kondisi kosong -->
            <p v-if="jumlah === 0" class="py-6 text-center text-xs text-gray-400 dark:text-gray-500">Belum ada aktivitas peminjaman.</p>
        </div>
    </div>
</template>

<style scoped>
/* Scrollbar tipis dan halus: 4px, ujung membulat, latar transparan. */
.aktivitas-scroll::-webkit-scrollbar {
    width: 2px;
}

.aktivitas-scroll::-webkit-scrollbar-track {
    background: transparent;
}

.aktivitas-scroll::-webkit-scrollbar-thumb {
    background-color: rgba(156, 163, 175, 0.45);
    border-radius: 9999px;
}

.aktivitas-scroll::-webkit-scrollbar-thumb:hover {
    background-color: rgba(107, 114, 128, 0.7);
}

:global(.dark) .aktivitas-scroll::-webkit-scrollbar-thumb {
    background-color: rgba(156, 163, 175, 0.3);
}

:global(.dark) .aktivitas-scroll::-webkit-scrollbar-thumb:hover {
    background-color: rgba(209, 213, 219, 0.5);
}

/* Cadangan untuk browser tanpa dukungan ::-webkit-scrollbar (mis. Firefox). */
@supports not selector(::-webkit-scrollbar) {
    .aktivitas-scroll {
        scrollbar-width: thin;
        scrollbar-color: rgba(156, 163, 175, 0.5) transparent;
    }
}
</style>
