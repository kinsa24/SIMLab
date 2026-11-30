<script setup lang="ts">
import { CalendarDays, ChevronLeft, ChevronRight, Package, Search } from "lucide-vue-next";
import StatusBadge from "@/Components/Badge/StatusBadge.vue";
import { isTerlambat, peminjamanTujuanLabel, userStatusLabels } from "@/composables/usePeminjaman";
import { formatTanggal } from "@/utils/date";
import type { Peminjaman } from "@/types/models";

defineProps<{
    loans: Peminjaman[];
    selectedId: number | null;
    search: string;
    currentPage: number;
    totalPages: number;
}>();

const emit = defineEmits<{
    (e: "select", id: number): void;
    (e: "update:search", value: string): void;
    (e: "page", page: number): void;
}>();
</script>

<template>
    <div class="min-w-0 overflow-hidden rounded-lg border border-border bg-card">
        <!-- Pencarian -->
        <div class="border-b border-border px-4 py-3 sm:px-5">
            <div
                class="flex h-9 items-center gap-2.5 rounded-md border border-input bg-background px-3 transition-colors focus-within:border-primary"
            >
                <Search class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />

                <input
                    id="cari-kegiatan"
                    name="cari_kegiatan"
                    :value="search"
                    type="text"
                    placeholder="Cari pengajuan..."
                    aria-label="Cari pengajuan"
                    autocomplete="off"
                    class="block h-full min-w-0 flex-1 border-0 bg-transparent p-0 text-sm text-foreground shadow-none outline-none placeholder:text-muted-foreground focus:ring-0"
                    @input="emit('update:search', ($event.target as HTMLInputElement).value)"
                />
            </div>
        </div>

        <!-- Daftar pengajuan: satu kartu per pengajuan -->
        <ul class="space-y-2 p-3 sm:p-4">
            <li v-for="loan in loans" :key="loan.id">
                <div
                    class="flex min-w-0 flex-col overflow-hidden rounded-lg border bg-card transition-colors"
                    :class="selectedId === loan.id ? 'border-primary/50' : 'border-border'"
                >
                    <!-- Judul + status -->
                    <div class="flex items-start justify-between gap-3 px-4 pt-3">
                        <span class="min-w-0 truncate text-sm font-semibold text-foreground">
                            {{ peminjamanTujuanLabel(loan.tujuan) }}
                        </span>

                        <StatusBadge
                            :status="loan.status"
                            :label="userStatusLabels(loan.status, isTerlambat(loan))"
                            :terlambat="isTerlambat(loan)"
                            dot
                            class="shrink-0"
                        />
                    </div>

                    <!-- Tanggal + jumlah barang -->
                    <div class="mt-1 flex flex-wrap items-center gap-x-1.5 px-4 pb-3 text-[11px] text-muted-foreground">
                        <CalendarDays class="size-3.5 shrink-0" aria-hidden="true" />
                        <span class="tabular-nums">{{ formatTanggal(loan.tanggal_pinjam) }}</span>

                        <span aria-hidden="true">·</span>

                        <Package class="size-3.5 shrink-0" aria-hidden="true" />
                        <span><span class="tabular-nums">{{ loan.jumlah_item }}</span> barang</span>
                    </div>

                    <!-- Aksi: hanya baris ini yang bisa diklik menuju detail -->
                    <button
                        type="button"
                        class="flex w-full items-center justify-between border-t border-border px-4 py-2 text-xs font-medium text-link transition-colors hover:bg-muted/50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ring"
                        :class="selectedId === loan.id ? 'bg-muted/40' : ''"
                        :aria-current="selectedId === loan.id ? 'true' : undefined"
                        @click="emit('select', loan.id)"
                    >
                        Lihat detail
                        <ChevronRight class="size-3.5 shrink-0" aria-hidden="true" />
                    </button>
                </div>
            </li>

            <!-- Empty state -->
            <li v-if="!loans.length" class="px-5 py-10 text-center">
                <p class="text-sm font-medium text-foreground">
                    {{ search ? "Pengajuan tidak ditemukan" : "Belum ada pengajuan" }}
                </p>

                <p class="mt-1 text-xs text-muted-foreground">
                    {{ search ? "Coba gunakan kata kunci lainnya." : "Pengajuan peminjaman akan ditampilkan di sini." }}
                </p>
            </li>
        </ul>

        <!-- Pagination -->
        <div v-if="totalPages > 1" class="flex items-center justify-between border-t border-border px-4 py-2.5 sm:px-5">
            <button
                type="button"
                class="inline-flex min-h-8 items-center gap-1 rounded-md px-2 text-xs font-medium text-muted-foreground transition-colors hover:bg-muted hover:text-foreground disabled:pointer-events-none disabled:opacity-40"
                :disabled="currentPage <= 1"
                @click="emit('page', currentPage - 1)"
            >
                <ChevronLeft class="size-3.5" aria-hidden="true" />
                Sebelumnya
            </button>

            <span class="text-xs tabular-nums text-muted-foreground"> {{ currentPage }} / {{ totalPages }} </span>

            <button
                type="button"
                class="inline-flex min-h-8 items-center gap-1 rounded-md px-2 text-xs font-medium text-muted-foreground transition-colors hover:bg-muted hover:text-foreground disabled:pointer-events-none disabled:opacity-40"
                :disabled="currentPage >= totalPages"
                @click="emit('page', currentPage + 1)"
            >
                Berikutnya
                <ChevronRight class="size-3.5" aria-hidden="true" />
            </button>
        </div>
    </div>
</template>