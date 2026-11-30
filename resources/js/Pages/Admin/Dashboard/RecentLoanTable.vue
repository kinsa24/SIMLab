<!-- RecentLoanTable.vue -->
<script setup lang="ts">
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import { ArrowRight } from "lucide-vue-next";
import type { DashboardActionableLoan } from "@/types/dashboard";
import {
    formatPengembalianTanggal,
    labelStatusPengembalian,
} from "@/Pages/Admin/Pengembalian/composables/usePengembalianIndex";

const props = defineProps<{
    rows: DashboardActionableLoan[];
}>();

const jumlah = computed(() => props.rows.length);

const dateRange = formatPengembalianTanggal;
const statusLabels = labelStatusPengembalian;

/** Inisial kapital: 1 kata → 2 huruf pertama; 2 kata → huruf tiap kata; >2 kata → kata pertama + terakhir. */
function inisial(nama: string): string {
    const kata = nama.trim().split(/\s+/).filter(Boolean);

    if (kata.length === 0) return "";
    if (kata.length === 1) return kata[0].slice(0, 2).toUpperCase();
    if (kata.length === 2) return (kata[0][0] + kata[1][0]).toUpperCase();

    return (kata[0][0] + kata[kata.length - 1][0]).toUpperCase();
}

/**
 * Warna status: keterlambatan merah, sisanya (menunggu pengembalian) oranye.
 * Dipakai bersama oleh avatar dan pill status supaya warnanya selalu sama.
 */
const kelasTerlambat = "bg-red-500/10 text-red-600 dark:bg-red-500/15 dark:text-red-400";
const kelasMenunggu = "bg-orange-500/10 text-orange-600 dark:bg-orange-500/15 dark:text-orange-400";

function statusBadgeClass(label: string): string {
    return label.startsWith("Terlambat") ? kelasTerlambat : kelasMenunggu;
}

/** Avatar mengikuti status terkuat: merah bila ada keterlambatan, selain itu oranye. */
function avatarClass(row: DashboardActionableLoan): string {
    return statusLabels(row).some((label) => label.startsWith("Terlambat")) ? kelasTerlambat : kelasMenunggu;
}

function daftarBarang(row: DashboardActionableLoan): string[] {
    return row.barang;
}
</script>

<template>
    <div class="flex flex-col rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900">
        <!-- Header (sama dengan Aktivitas Peminjam Terbaru) -->
        <div class="flex shrink-0 items-start justify-between gap-2">
            <div class="min-w-0">
                <p class="text-sm font-semibold text-gray-800 dark:text-white/90">Aktifitas Ajuan Pengembalian dan Keterlambatan</p>
                <p class="text-[11px] text-gray-400 dark:text-gray-500">{{ jumlah }} perlu ditindaklanjuti</p>
            </div>

            <Link
                v-if="jumlah > 0"
                :href="stafPath('/admin/pengembalian')"
                class="inline-flex shrink-0 items-center gap-1 text-[11px] font-medium text-blue-600 underline-offset-2 hover:underline dark:text-blue-400"
            >
                Lihat semua
                <ArrowRight class="h-3 w-3" />
            </Link>
        </div>

        <div class="aktivitas-scroll mt-2 -mr-3 min-h-0 flex-1 overflow-y-auto pr-3">
            <div
                v-for="row in rows"
                :key="row.id"
                class="flex items-center gap-2.5 border-b border-gray-100 py-2 last:border-0 dark:border-gray-800"
            >
                <!-- Avatar inisial berwarna status -->
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full" :class="avatarClass(row)">
                    <span class="text-[11px] font-semibold">{{ inisial(row.nama) }}</span>
                </div>

                <!-- Nama + baris status/barang -->
                <div class="min-w-0 flex-1">
                    <div class="flex min-w-0 items-baseline gap-1">
                        <p class="truncate text-xs font-medium text-gray-800 dark:text-white/90">
                            {{ row.nama }}
                        </p>
                        <span class="shrink-0 text-[10px] text-gray-400 dark:text-gray-500">· {{ row.identifier }}</span>
                    </div>

                    <div class="mt-0.5 flex items-center gap-1.5">
                        <!-- Pill status berwarna (bisa dua: menunggu pengembalian + terlambat) -->
                        <span
                            v-for="label in statusLabels(row)"
                            :key="label"
                            class="shrink-0 rounded-full px-1.5 text-[10px] font-medium whitespace-nowrap"
                            :class="statusBadgeClass(label)"
                        >
                            {{ label }}
                        </span>

                        <!-- Nama barang pertama (dipotong) -->
                        <p
                            class="min-w-0 flex-1 truncate text-[11px] text-gray-500 dark:text-gray-400"
                            :title="daftarBarang(row).join('\n')"
                        >
                            {{ daftarBarang(row)[0] ?? "-" }}
                        </p>

                        <span
                            v-if="daftarBarang(row).length > 1"
                            class="shrink-0 rounded-full bg-gray-100 px-1.5 text-[10px] font-medium text-gray-500 dark:bg-white/10 dark:text-gray-300"
                        >
                            +{{ daftarBarang(row).length - 1 }}
                        </span>
                    </div>
                </div>

                <!-- Tanggal pinjam - rencana kembali -->
                <p class="shrink-0 text-right text-[10px] whitespace-nowrap text-gray-400 dark:text-gray-500">
                    {{ dateRange(row) }}
                </p>
            </div>

            <!-- Kondisi kosong -->
            <p v-if="jumlah === 0" class="py-6 text-center text-xs text-gray-400 dark:text-gray-500">
                Tidak ada pengembalian yang perlu ditindaklanjuti.
            </p>
        </div>
    </div>
</template>

<style scoped>
/* Scrollbar tipis dan halus: 2px, ujung membulat, latar transparan. */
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
