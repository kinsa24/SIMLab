<script setup lang="ts">
import { computed } from "vue";
import Modal from "@/Components/Modal/Modal.vue";
import DataTable from "@/Components/Table/DataTable.vue";
import AlertCard from "@/Components/Card/AlertCard.vue";
import AuditLabel from "@/Components/Audit/AuditLabel.vue";
import {
    X,
    Ban,
    ClipboardList,
    FileDown,
    FileText,
    PackageCheck,
    Check,
    AlertTriangle,
    User,
    BookmarkCheck,
    ListOrdered,
    Boxes,
    CalendarDays,
    CalendarCheck,
} from "lucide-vue-next";
import { formatTanggalWaktu } from "@/utils/date";
import { formatPeriodePeminjaman, peminjamanTujuanLabel, tanggalPinjamSudahLewat } from "@/composables/usePeminjaman";
import type { Peminjaman } from "@/types/models";

const props = defineProps<{
    open: boolean;
    row: Peminjaman | null;
    canApprove: boolean;
    approving: boolean;
    canReject: boolean;
    rejecting: boolean;
    canSerahkan: boolean;
    serahkanLoading: boolean;
    canBatalkan: boolean;
    batalkanLoading: boolean;
}>();

const emit = defineEmits<{
    (e: "close"): void;
    (e: "approve"): void;
    (e: "reject"): void;
    (e: "serahkan"): void;
    (e: "batalkan"): void;
}>();

const tanggalLewat = computed(() => !!props.row && tanggalPinjamSudahLewat(props.row));

// jumlah_item hanya menghitung baris barang, volume menjumlahkan kuantitas tiap barang.
const totalVolume = computed(() => (props.row?.details ?? []).reduce((total, item) => total + item.jumlah, 0));

// Footer hanya muncul jika ada tombol aksi yang tampil,
// supaya tidak ada bar kosong untuk status Selesai/Ditolak/Dipinjam.
const hasFooterActions = computed(
    () => !!props.row && (props.canSerahkan || props.canReject || props.canBatalkan || props.row.status === "menunggu"),
);

function downloadFormulir(): void {
    if (!props.row) return;

    window.location.href = stafPath(`/admin/peminjaman/${props.row.id}/formulir/pdf`);
}

const sectionTitle = "text-[11px] font-medium uppercase tracking-wider text-gray-400 dark:text-gray-400";
const dtClass = "flex items-center gap-1.5 text-[12px] text-gray-500 dark:text-gray-400";
// pl-5 (20px) menyamakan awal data dengan awal teks label, bukan dengan ikon.
const ddClass = "mt-1.5 break-words pl-5 text-[13px] font-medium leading-snug text-gray-800 dark:text-white/90";
</script>

<template>
    <Modal
        :open="open && !!row"
        max-width="max-w-2xl"
        panel-class="rounded-xl border border-gray-200 bg-white shadow-xl dark:border-gray-700 dark:bg-gray-900"
        body-class="p-0"
        overlay-class="fixed inset-0 z-50 overflow-y-auto bg-black/40 px-3 py-4 sm:px-4 sm:py-8"
        @close="emit('close')"
    >
        <template v-if="row">
            <!-- Header -->
            <div
                class="flex items-start gap-3 border-b border-gray-100 px-4 py-4 sm:items-center sm:gap-4 sm:px-6 sm:py-4 dark:border-gray-800"
            >
                <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-cyan-50 text-cyan-700 dark:bg-cyan-500/10 dark:text-cyan-400"
                    aria-hidden="true"
                >
                    <ClipboardList class="h-5 w-5" />
                </div>

                <div class="min-w-0 flex-1">
                    <h2 class="text-base font-semibold text-gray-800 sm:text-lg dark:text-white/90">Detail Peminjaman</h2>
                    <p class="mt-0.5 text-xs text-gray-500 sm:text-sm dark:text-gray-400">Lihat detail pengajuan peminjaman barang.</p>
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
            <div class="px-4 pt-5 sm:px-6">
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

            <!-- Keperluan -->
            <div v-if="row.catatan" class="px-4 pt-4 sm:px-6">
                <div
                    class="rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm leading-relaxed text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300"
                >
                    <span class="font-bold text-gray-800 dark:text-white/90"> Keperluan: </span>
                    {{ row.catatan }}
                </div>
            </div>

            <!-- File Pendukung -->
            <div v-if="row.file_pendukung" class="px-4 pt-4 sm:px-6">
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
            <div class="px-4 pt-5 pb-5 sm:px-6">
                <p :class="sectionTitle">Daftar Barang</p>

                <!-- DataTable standar proyek; mobile: kartu bertumpuk seperti halaman lain -->
                <DataTable
                    class="mt-3"
                    min-width="0"
                    :columns="[
                        { label: 'No', align: 'center', width: '44px' },
                        { label: 'Nama Barang' },
                        { label: 'Volume', align: 'center', width: '88px' },
                    ]"
                    :total="(row.details ?? []).length"
                    :current-page="1"
                    :total-pages="1"
                    :per-page="(row.details ?? []).length || 1"
                    empty-text="Tidak ada item."
                >
                    <template #mobile>
                        <div v-for="(item, index) in row.details ?? []" :key="item.id" class="flex items-start gap-3 px-4 py-3.5">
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
                    </template>

                    <template #body="{ offset }">
                        <tr v-for="(item, index) in row.details ?? []" :key="item.id">
                            <td class="!px-2 !text-center align-top">
                                {{ offset + index + 1 }}
                            </td>

                            <td class="!text-gray-800 align-top dark:!text-white/90">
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

                            <td class="!px-2 !text-center align-top">
                                {{ item.jumlah }}
                                {{ item.barang?.satuan?.nama_satuan }}
                            </td>
                        </tr>
                    </template>
                </DataTable>
            </div>

            <!-- Peringatan tanggal lewat -->
            <div v-if="row.status === 'menunggu' && tanggalLewat" class="px-4 pb-5 sm:px-6">
                <AlertCard
                    variant="amber"
                    class="!border-amber-200 !bg-amber-50 !text-amber-700 text-xs dark:!border-amber-500/30 dark:!bg-amber-500/10 dark:!text-amber-400"
                >
                    <span class="flex items-start gap-2">
                        <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0" />
                        <span>
                            <span class="font-bold">Tanggal pinjam sudah lewat.</span>
                            Minta peminjam mengubah tanggal peminjaman sebelum pengajuan disetujui.
                        </span>
                    </span>
                </AlertCard>
            </div>

            <!-- Peringatan tanggal pengambilan lewat (Siap Diambil) -->
            <div v-if="row.status === 'disetujui' && tanggalLewat" class="px-4 pb-5 sm:px-6">
                <AlertCard
                    variant="amber"
                    class="!border-amber-200 !bg-amber-50 !text-amber-700 text-xs dark:!border-amber-500/30 dark:!bg-amber-500/10 dark:!text-amber-400"
                >
                    <span class="flex items-start gap-2">
                        <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0" />
                        <span>
                            <span class="font-bold">Tanggal pengambilan sudah lewat.</span>
                            Batalkan pengajuan jika peminjam tidak datang mengambil barang.
                        </span>
                    </span>
                </AlertCard>
            </div>

            <!-- Footer (hanya tombol aksi; tampil bila ada aksi yang tersedia) -->
            <div
                v-if="hasFooterActions"
                class="flex flex-col-reverse gap-3 border-t border-gray-100 bg-gray-50 px-4 py-4 sm:flex-row sm:justify-end sm:px-6 dark:border-gray-800 dark:bg-white/[0.02]"
            >
                <button
                    v-if="canBatalkan"
                    type="button"
                    :disabled="batalkanLoading || serahkanLoading"
                    @click="emit('batalkan')"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-md border border-red-200 bg-white px-4 py-2 text-xs font-semibold text-red-600 shadow-sm transition duration-150 ease-in-out hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-400/50 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto dark:border-red-500/30 dark:bg-gray-900 dark:text-red-400 dark:hover:bg-red-500/10"
                >
                    <Ban class="size-4 shrink-0" aria-hidden="true" />
                    {{ batalkanLoading ? "Memproses..." : "Batalkan" }}
                </button>

                <button
                    v-if="canSerahkan"
                    type="button"
                    :disabled="serahkanLoading"
                    @click="emit('serahkan')"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-md !bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] !text-white px-4 py-2 text-xs font-semibold shadow-sm transition duration-150 ease-in-out hover:brightness-110 focus:outline-none focus:ring-2 focus:ring-gray-400/50 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto"
                >
                    <PackageCheck class="size-4 shrink-0" aria-hidden="true" />
                    {{ serahkanLoading ? "Memproses..." : "Penyerahan" }}
                </button>

                <button
                    v-if="canReject"
                    type="button"
                    :disabled="rejecting || approving || serahkanLoading"
                    @click="emit('reject')"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-md bg-red-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition duration-150 ease-in-out hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-400/50 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto"
                >
                    <X class="size-4 shrink-0" aria-hidden="true" />
                    {{ rejecting ? "Memproses..." : "Tolak" }}
                </button>

                <button
                    v-if="row.status === 'menunggu'"
                    type="button"
                    :disabled="!canApprove || approving"
                    :title="tanggalLewat ? 'Tanggal pinjam sudah lewat. Minta peminjam mengubah tanggal.' : undefined"
                    @click="emit('approve')"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-md !bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] !text-white px-4 py-2 text-xs font-semibold shadow-sm transition duration-150 ease-in-out hover:brightness-110 focus:outline-none focus:ring-2 focus:ring-gray-400/50 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto"
                >
                    <Check class="size-4 shrink-0" aria-hidden="true" />
                    {{ approving ? "Memproses..." : "Approve" }}
                </button>
            </div>

            <div class="px-4 pb-4 sm:px-6">
                <AuditLabel tipe="peminjamans" :id="row?.id ?? null" transaksi />
            </div>
        </template>
    </Modal>
</template>
