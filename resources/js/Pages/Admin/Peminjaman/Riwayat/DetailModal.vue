<script setup lang="ts">
import { computed } from "vue";
import Modal from "@/Components/Modal/Modal.vue";
import DataTable from "@/Components/Table/DataTable.vue";
import AlertCard from "@/Components/Card/AlertCard.vue";
import AuditLabel from "@/Components/Audit/AuditLabel.vue";
import { X, FileDown, FileText, History, User, BookmarkCheck, ListOrdered, Boxes, CalendarDays, CalendarCheck } from "lucide-vue-next";
import { formatTanggalWaktu } from "@/utils/date";
import { formatPeriodePeminjaman, kondisiView, peminjamanTujuanLabel } from "@/composables/usePeminjaman";
import type { Peminjaman, PeminjamanDetail } from "@/types/models";

const props = defineProps<{
    open: boolean;
    row: Peminjaman | null;
    items: PeminjamanDetail[];
    total: number;
    currentPage: number;
    totalPages: number;
    perPage: number;
}>();

const emit = defineEmits<{
    (e: "close"): void;
    (e: "update:currentPage", page: number): void;
}>();

function downloadFormulir(): void {
    if (!props.row) return;

    window.location.href = stafPath(`/admin/peminjaman/${props.row.id}/formulir/pdf`);
}

// Kolom Kondisi hanya tampil jika ada item yang punya data kondisi
// (mis. status Selesai). Untuk Ditolak/Menunggu kolom ini disembunyikan.
const showKondisi = computed(() => props.items.some((item) => !kondisiView(item).kosong));

// jumlah_item hanya menghitung baris barang, volume menjumlahkan kuantitas tiap barang.
const totalVolume = computed(() => (props.row?.details ?? []).reduce((total, item) => total + item.jumlah, 0));

const columns = computed(() => {
    const cols: Array<string | { label: string; align?: "center"; width?: string }> = [
        { label: "No", align: "center", width: "56px" },
        { label: "Barang", width: "58%" },
        { label: "Volume", align: "center", width: "100px" },
    ];
    if (showKondisi.value) cols.push({ label: "Kondisi", align: "center", width: "140px" });
    return cols;
});

const sectionTitle = "text-[11px] font-medium uppercase tracking-wider text-gray-400 dark:text-gray-400";
const dtClass = "flex items-center gap-1.5 text-[12px] text-gray-500 dark:text-gray-400";
// pl-5 (20px) menyamakan awal data dengan awal teks label, bukan dengan ikon.
const ddClass = "mt-1.5 break-words pl-5 text-[13px] font-medium leading-snug text-gray-800 dark:text-white/90";
</script>

<template>
    <Modal
        :open="open && !!row"
        max-width="max-w-3xl"
        panel-class="rounded-xl border border-gray-200 bg-white shadow-xl dark:border-gray-700 dark:bg-gray-900"
        body-class="p-0"
        overlay-class="fixed inset-0 z-50 overflow-y-auto bg-black/40 px-3 py-4 sm:px-4 sm:py-8"
        @close="emit('close')"
    >
        <template v-if="row">
            <!-- Header -->
            <div
                class="flex items-start gap-3 border-b border-gray-100 px-4 py-4 sm:items-center sm:gap-4 sm:px-8 sm:py-5 dark:border-gray-800"
            >
                <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-cyan-50 text-cyan-700 sm:h-11 sm:w-11 dark:bg-cyan-500/10 dark:text-cyan-400"
                    aria-hidden="true"
                >
                    <History class="h-5 w-5" />
                </div>

                <div class="min-w-0 flex-1">
                    <h2 class="text-base font-semibold text-gray-800 sm:text-lg dark:text-white/90">Detail Riwayat Peminjaman</h2>
                    <p class="mt-0.5 text-xs text-gray-500 sm:text-sm dark:text-gray-400">Lihat detail riwayat peminjaman barang.</p>
                </div>

                <!-- Aksi: PDF (ghost button) + Tutup -->
                <div class="-mr-1 flex shrink-0 items-center gap-0.5 sm:-mr-2 sm:gap-1">
                    <button
                        type="button"
                        title="Download PDF"
                        aria-label="Download PDF"
                        class="inline-flex h-9 w-9 items-center justify-center gap-1.5 rounded-lg text-xs font-medium text-gray-500 transition hover:bg-cyan-50 hover:text-cyan-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500/40 sm:w-auto sm:px-3 dark:text-gray-400 dark:hover:bg-cyan-500/10 dark:hover:text-cyan-400"
                        @click="downloadFormulir"
                    >
                        <FileDown class="size-[18px] shrink-0" aria-hidden="true" />
                        <span class="hidden sm:inline">PDF</span>
                    </button>

                    <button
                        type="button"
                        aria-label="Tutup"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-gray-400 transition hover:bg-gray-100 hover:text-gray-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-gray-400/40 dark:hover:bg-gray-800 dark:hover:text-gray-300"
                        @click="emit('close')"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>
            </div>

            <!-- Informasi Peminjaman: 3 kolom x 2 baris; kolom kiri paling lebar, kanan paling sempit -->
            <div class="px-4 pt-5 sm:px-8 sm:pt-6">
                <p :class="sectionTitle">Informasi Peminjaman</p>

                <dl
                    class="mt-2 grid grid-cols-2 gap-x-6 gap-y-5 rounded-xl border border-gray-200 px-5 py-4 sm:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_minmax(0,0.8fr)] dark:border-gray-800"
                >
                    <!-- Baris 1: Peminjam | Tujuan | Jumlah barang -->
                    <div class="min-w-0">
                        <dt :class="dtClass">
                            <User class="size-3.5 shrink-0" aria-hidden="true" />
                            Peminjam
                        </dt>
                        <dd :class="ddClass">{{ row.user?.nama_lengkap ?? "-" }}</dd>
                        <p class="mt-0 pl-5 text-[11px] leading-tight tabular-nums text-gray-500 dark:text-gray-400">
                            {{ row.user?.identifier ?? "-" }}
                        </p>
                    </div>

                    <div class="min-w-0">
                        <dt :class="dtClass">
                            <BookmarkCheck class="size-3.5 shrink-0" aria-hidden="true" />
                            Tujuan
                        </dt>
                        <dd :class="ddClass">{{ peminjamanTujuanLabel(row.tujuan) }}</dd>
                    </div>

                    <div class="min-w-0">
                        <dt :class="dtClass">
                            <ListOrdered class="size-3.5 shrink-0" aria-hidden="true" />
                            Jumlah barang
                        </dt>
                        <dd :class="[ddClass, 'tabular-nums']">{{ row.jumlah_item }} barang</dd>
                    </div>

                    <!-- Baris 2: Tanggal pinjam – kembali | Dikembalikan | Volume -->
                    <div class="min-w-0">
                        <dt :class="dtClass">
                            <CalendarDays class="size-3.5 shrink-0" aria-hidden="true" />
                            Tanggal pinjam – kembali
                        </dt>
                        <dd :class="[ddClass, 'tabular-nums']">
                            {{ formatPeriodePeminjaman(row.tujuan, row.tanggal_pinjam, row.tanggal_rencana_kembali) }}
                        </dd>
                    </div>

                    <div class="min-w-0">
                        <dt :class="dtClass">
                            <CalendarCheck class="size-3.5 shrink-0" aria-hidden="true" />
                            Dikembalikan
                        </dt>
                        <dd :class="[ddClass, 'tabular-nums']">
                            {{ row.tanggal_pengembalian ? formatTanggalWaktu(row.tanggal_pengembalian) : "-" }}
                        </dd>
                    </div>

                    <div class="min-w-0">
                        <dt :class="dtClass">
                            <Boxes class="size-3.5 shrink-0" aria-hidden="true" />
                            Volume
                        </dt>
                        <dd :class="[ddClass, 'tabular-nums']">{{ totalVolume }} volume</dd>
                    </div>
                </dl>
            </div>

            <!-- Alasan Penolakan -->
            <div v-if="row.status === 'ditolak' && row.catatan_penolakan" class="px-4 pt-4 sm:px-8">
                <AlertCard rounded="xl" padding="p-3" class="text-xs sm:text-sm">
                    <span class="font-bold">Alasan Penolakan:</span>
                    {{ row.catatan_penolakan }}
                </AlertCard>
            </div>

            <!-- Catatan Pembatalan (diisi sistem) -->
            <div v-if="row.status === 'dibatalkan' && row.catatan_pembatalan" class="px-4 pt-4 sm:px-8">
                <AlertCard rounded="xl" padding="p-3" class="text-xs sm:text-sm">
                    <span class="font-bold">Catatan:</span>
                    {{ row.catatan_pembatalan }}
                </AlertCard>
            </div>

            <!-- Keperluan -->
            <div v-if="row.catatan" class="px-4 pt-4 sm:px-8">
                <div
                    class="rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm leading-relaxed text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300"
                >
                    <span class="font-bold text-gray-800 dark:text-white/90"> Keperluan: </span>
                    {{ row.catatan }}
                </div>
            </div>

            <!-- File Pendukung -->
            <div v-if="row.file_pendukung" class="px-4 pt-4 sm:px-8">
                <a
                    :href="stafPath(`/admin/peminjaman/${row.id}/file-pendukung`)"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex items-center gap-2 rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800"
                >
                    <FileText class="size-4 shrink-0" aria-hidden="true" />
                    Lihat File Pendukung (PDF)
                </a>
            </div>

            <!-- Daftar Barang -->
            <div class="px-4 pt-5 pb-5 sm:px-8 sm:pt-6 sm:pb-6">
                <p :class="sectionTitle">Daftar Barang</p>

                <DataTable
                    class="mt-3"
                    min-width="0"
                    :columns="columns"
                    :total="total"
                    :current-page="currentPage"
                    :total-pages="totalPages"
                    :per-page="perPage"
                    empty-text="Tidak ada item."
                    @update:current-page="emit('update:currentPage', $event)"
                >
                    <template #mobile>
                        <div v-for="(item, index) in items" :key="item.id" class="px-4 py-3.5 sm:px-6">
                            <div class="flex items-start gap-3">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-gray-800 dark:text-white/90">
                                        <span class="mr-1 font-normal text-gray-400">{{ index + 1 }}.</span>
                                        {{ item.barang?.nama_barang ?? "-" }}
                                    </p>

                                    <div class="mt-0.5 flex flex-wrap items-center gap-1.5">
                                        <span
                                            class="rounded bg-gray-100 px-1.5 py-0.5 text-[11px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                                        >
                                            {{ item.barang?.kode_barang }}
                                        </span>
                                        <span
                                            class="rounded bg-gray-100 px-1.5 py-0.5 text-[11px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                                        >
                                            {{ item.barang?.jenis?.nama_jenis }}
                                        </span>
                                    </div>
                                </div>

                                <div class="shrink-0 text-right text-xs text-gray-500 dark:text-gray-400">
                                    {{ item.jumlah }}
                                    {{ item.barang?.satuan?.nama_satuan }}
                                </div>
                            </div>

                            <div v-if="showKondisi" class="mt-2 flex flex-wrap items-center gap-1.5">
                                <template v-if="!kondisiView(item).kosong">
                                    <span
                                        v-if="kondisiView(item).baik > 0"
                                        class="inline-flex items-center rounded-lg bg-emerald-500/10 px-2 py-1 text-xs text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400"
                                    >
                                        {{ kondisiView(item).baik }}
                                        Baik
                                    </span>

                                    <span
                                        v-if="kondisiView(item).rusak > 0"
                                        class="inline-flex items-center rounded-lg bg-amber-500/10 px-2 py-1 text-xs text-amber-600 dark:bg-amber-500/15 dark:text-amber-400"
                                    >
                                        {{ kondisiView(item).rusak }}
                                        Rusak
                                    </span>
                                </template>

                                <span v-else class="text-xs text-gray-400 dark:text-gray-500">-</span>
                            </div>
                        </div>
                    </template>

                    <template #body="{ offset }">
                        <tr v-for="(item, index) in items" :key="item.id">
                            <td class="!text-center">
                                {{ offset + index + 1 }}
                            </td>

                            <td class="!text-gray-800 dark:!text-white/90">
                                {{ item.barang?.nama_barang ?? "-" }}
                                <span class="mt-0.5 flex flex-wrap items-center gap-1.5">
                                    <span
                                        class="rounded bg-gray-100 px-1.5 py-0.5 text-[11px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                                    >
                                        {{ item.barang?.kode_barang }}
                                    </span>
                                    <span
                                        class="rounded bg-gray-100 px-1.5 py-0.5 text-[11px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                                    >
                                        {{ item.barang?.jenis?.nama_jenis }}
                                    </span>
                                </span>
                            </td>

                            <td class="!text-center">
                                {{ item.jumlah }}
                                {{ item.barang?.satuan?.nama_satuan }}
                            </td>

                            <td v-if="showKondisi" class="!text-center">
                                <template v-if="!kondisiView(item).kosong">
                                    <span
                                        v-if="kondisiView(item).baik > 0"
                                        class="inline-flex items-center rounded-lg bg-emerald-500/10 px-2 py-1 text-xs text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400"
                                    >
                                        {{ kondisiView(item).baik }}
                                        Baik
                                    </span>

                                    <span
                                        v-if="kondisiView(item).rusak > 0"
                                        class="ml-1 inline-flex items-center rounded-lg bg-amber-500/10 px-2 py-1 text-xs text-amber-600 dark:bg-amber-500/15 dark:text-amber-400"
                                    >
                                        {{ kondisiView(item).rusak }}
                                        Rusak
                                    </span>
                                </template>

                                <span v-else class="text-xs text-gray-400 dark:text-gray-500 sm:text-sm">-</span>
                            </td>
                        </tr>
                    </template>
                </DataTable>
            </div>

            <div class="px-4 pb-4 sm:px-8">
                <AuditLabel tipe="peminjamans" :id="row?.id ?? null" transaksi />
            </div>
        </template>
    </Modal>
</template>
