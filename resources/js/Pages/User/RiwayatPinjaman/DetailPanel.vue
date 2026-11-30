<script setup lang="ts">
import { computed, toRef } from "vue";
import ConfirmDialog from "@/Components/Modal/ConfirmDialog.vue";
import AlertCard from "@/Components/Card/AlertCard.vue";
import StatusBadge from "@/Components/Badge/StatusBadge.vue";
import { XCircle, PackageCheck, CalendarDays, CalendarCheck, BookmarkCheck, ListOrdered } from "lucide-vue-next";
import { isTerlambat, userStatusLabels, peminjamanTujuanLabel, formatPeriodePeminjaman } from "@/composables/usePeminjaman";
import { formatTanggalWaktu } from "@/utils/date";
import { useDetail } from "./composables/useDetail";
import BarangDipinjam from "./BarangDipinjam.vue";
import PerjalananStatus from "./PerjalananStatus.vue";
import UbahTanggalModal from "./UbahTanggalModal.vue";
import type { Peminjaman } from "@/types/models";

const props = defineProps<{
    peminjaman: Peminjaman;
}>();

const {
    dipinjamItems,
    showSerahNote,
    showReturnNote,
    canSubmitReturn,
    canCancel,
    canEditTanggal,
    tanggalLewat,
    showUbahTanggal,
    openUbahTanggal,
    closeUbahTanggal,
    showConfirmReturn,
    submitting,
    submitError,
    confirmSubmitReturn,
    showConfirmCancel,
    cancelling,
    cancelError,
    confirmCancel,
} = useDetail(toRef(props, "peminjaman"));

const showCatatan = computed(
    () =>
        !!props.peminjaman.catatan_penolakan ||
        showSerahNote.value ||
        showReturnNote.value ||
        (props.peminjaman.status === "menunggu" && tanggalLewat.value) ||
        props.peminjaman.status === "dipinjam" ||
        props.peminjaman.status === "dibatalkan",
);

const showFooter = computed(() => canCancel.value || canSubmitReturn.value || canEditTanggal.value);

// Jumlah Unit: total kuantitas seluruh barang (bukan jumlah baris barang).
const totalUnit = computed(() => (props.peminjaman.details ?? []).reduce((total, item) => total + item.jumlah, 0));
</script>

<template>
    <div class="min-w-0">
        <div class="overflow-hidden rounded-lg border border-border bg-card">
            <!-- Judul + aksi -->
            <div class="flex flex-wrap items-center gap-2.5 px-5 py-4">
                <h2 class="min-w-0 break-words text-base font-semibold text-foreground">
                    {{ peminjamanTujuanLabel(peminjaman.tujuan) }}
                </h2>
                <StatusBadge
                    :status="peminjaman.status"
                    :label="userStatusLabels(peminjaman.status, isTerlambat(peminjaman))"
                    :terlambat="isTerlambat(peminjaman)"
                    dot
                    class="shrink-0"
                />
            </div>

            <!-- Informasi Peminjaman: 2 kolom di mobile, sebaris di desktop -->
            <div class="px-5 py-4">
                <dl
                    class="grid grid-cols-2 gap-x-6 gap-y-5 rounded-xl border border-gray-200 px-5 py-4 lg:grid-cols-4 dark:border-gray-800"
                >
                    <!-- Baris 1: Tujuan | Jumlah Unit -->
                    <div class="min-w-0">
                        <dt class="flex h-4 items-center gap-1.5 text-[12px] leading-none text-gray-500 dark:text-gray-400">
                            <BookmarkCheck class="size-3.5 shrink-0" aria-hidden="true" />
                            <span class="truncate">Tujuan</span>
                        </dt>
                        <dd class="mt-1.5 break-words pl-5 text-[13px] font-medium leading-snug text-gray-800 dark:text-white/90">
                            {{ peminjamanTujuanLabel(peminjaman.tujuan) }}
                        </dd>
                    </div>

                    <div class="min-w-0">
                        <dt class="flex h-4 items-center gap-1.5 text-[12px] leading-none text-gray-500 dark:text-gray-400">
                            <ListOrdered class="size-3.5 shrink-0" aria-hidden="true" />
                            <span class="truncate">Jumlah Unit</span>
                        </dt>
                        <dd class="mt-1.5 break-words pl-5 text-[13px] font-medium leading-snug tabular-nums text-gray-800 dark:text-white/90">
                            {{ totalUnit }} unit
                        </dd>
                    </div>

                    <!-- Baris 2: Pinjam – Kembali | Dikembalikan -->
                    <div class="min-w-0">
                        <dt class="flex h-4 items-center gap-1.5 text-[12px] leading-none text-gray-500 dark:text-gray-400">
                            <CalendarDays class="size-3.5 shrink-0" aria-hidden="true" />
                            <span class="truncate">Pinjam – Kembali</span>
                        </dt>
                        <dd class="mt-1.5 break-words pl-5 text-[13px] font-medium leading-snug tabular-nums text-gray-800 dark:text-white/90">
                            {{ formatPeriodePeminjaman(peminjaman.tujuan, peminjaman.tanggal_pinjam, peminjaman.tanggal_rencana_kembali) }}
                        </dd>
                    </div>

                    <div class="min-w-0">
                        <dt class="flex h-4 items-center gap-1.5 text-[12px] leading-none text-gray-500 dark:text-gray-400">
                            <CalendarCheck class="size-3.5 shrink-0" aria-hidden="true" />
                            <span class="truncate">Dikembalikan</span>
                        </dt>
                        <dd class="mt-1.5 break-words pl-5 text-[13px] font-medium leading-snug tabular-nums text-gray-800 dark:text-white/90">
                            {{ peminjaman.tanggal_pengembalian ? formatTanggalWaktu(peminjaman.tanggal_pengembalian) : "-" }}
                        </dd>
                    </div>
                </dl>
            </div>

            <!-- Catatan / info -->
            <div v-if="showCatatan" class="space-y-3 border-t border-border px-5 py-4 text-xs">
                <AlertCard v-if="peminjaman.catatan_penolakan" class="text-xs">
                    <span class="font-medium">Ditolak:</span>
                    {{ peminjaman.catatan_penolakan }}
                </AlertCard>

                <AlertCard
                    v-if="peminjaman.status === 'menunggu' && tanggalLewat"
                    variant="amber"
                    class="!border-amber-200 !bg-amber-50 !text-amber-700 text-xs dark:!border-amber-500/30 dark:!bg-amber-500/10 dark:!text-amber-400"
                >
                    <span class="font-bold">Tanggal pinjam sudah lewat.</span>
                    Ubah tanggal peminjaman agar admin dapat menyetujui pengajuan ini.
                </AlertCard>

                <AlertCard v-if="peminjaman.status === 'dibatalkan'" variant="slate" class="text-xs">
                    <template v-if="peminjaman.catatan_pembatalan">
                        <span class="font-bold">Catatan:</span>
                        {{ peminjaman.catatan_pembatalan }}
                    </template>
                    <template v-else>
                        <span class="font-medium">Dibatalkan:</span>
                        Pengajuan ini anda telah batalkan sebelum diverifikasi admin. Buat pengajuan baru jika masih ingin meminjam barang.
                    </template>
                </AlertCard>

                <AlertCard v-if="showSerahNote" variant="emerald" class="text-xs">
                    <span class="font-bold">Catatan:</span>
                    Ajuan telah diverifikasi. Silakan temui admin Laboratorium JTIK untuk proses penyerahan barang.
                </AlertCard>

                <AlertCard
                    v-if="peminjaman.status === 'dipinjam'"
                    variant="amber"
                    class="!border-amber-200 !bg-amber-50 !text-amber-700 text-xs dark:!border-amber-500/30 dark:!bg-amber-500/10 dark:!text-amber-400"
                >
                    <span class="font-bold">Catatan:</span>
                    Barang jenis Bahan tidak wajib dikembalikan, namun
                    <strong>jenis Alat wajib dikembalikan</strong>
                    sesuai tanggal/waktu yang telah ditentukan!
                </AlertCard>

                <AlertCard
                    v-if="showReturnNote"
                    variant="amber"
                    class="!border-amber-200 !bg-amber-50 !text-amber-700 text-xs dark:!border-amber-500/30 dark:!bg-amber-500/10 dark:!text-amber-400"
                >
                    <span class="font-bold">Catatan:</span>
                    Segera kembalikan barang ke Laboratorium agar diproses oleh admin laboratorium.
                </AlertCard>
            </div>

            <BarangDipinjam :details="peminjaman.details ?? []" :header-status="peminjaman.status" />

            <PerjalananStatus :peminjaman="peminjaman" />

            <!-- Footer aksi -->
            <div
                v-if="showFooter"
                class="flex flex-col-reverse gap-2 border-t border-border bg-muted/40 px-5 py-4 sm:flex-row sm:justify-end"
            >
                <button
                    v-if="canEditTanggal"
                    type="button"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-md border border-input bg-card px-4 py-2 text-xs font-medium text-foreground transition-colors hover:bg-muted sm:w-auto"
                    @click="openUbahTanggal"
                >
                    <CalendarDays class="h-4 w-4" aria-hidden="true" />
                    Ubah Tanggal
                </button>

                <button
                    v-if="canCancel"
                    type="button"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-md border border-input bg-card px-4 py-2 text-xs font-medium text-red-600 transition-colors hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10 sm:w-auto"
                    @click="showConfirmCancel = true"
                >
                    <XCircle class="h-4 w-4" aria-hidden="true" />
                    Batalkan Pengajuan
                </button>

                <button
                    v-if="canSubmitReturn"
                    type="button"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-md bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] px-4 py-2 text-xs font-medium text-white transition hover:brightness-110 sm:w-auto"
                    @click="showConfirmReturn = true"
                >
                    <PackageCheck class="h-4 w-4" aria-hidden="true" />
                    Ajukan Pengembalian
                </button>
            </div>
        </div>

        <!-- Dialog Konfirmasi Pengembalian -->
        <ConfirmDialog
            v-model:open="showConfirmReturn"
            title="Ajukan Pengembalian?"
            :description="`Kamu akan mengajukan pengembalian semua barang (${dipinjamItems.length} barang). Tanggal pengembalian akan dicatat oleh admin saat barang kamu diterima dan diverifikasi.`"
            confirm-label="Ya, Ajukan"
            :loading="submitting"
            loading-label="Mengirim..."
            @confirm="confirmSubmitReturn"
        >
            <p v-if="submitError" class="rounded-xl bg-red-50 px-4 py-2 text-sm text-red-600 dark:bg-red-500/10 dark:text-red-400">
                {{ submitError }}
            </p>
        </ConfirmDialog>

        <!-- Dialog Konfirmasi Pembatalan -->
        <ConfirmDialog
            v-model:open="showConfirmCancel"
            title="Batalkan Pengajuan?"
            description="Pengajuan yang dibatalkan tidak dapat diproses kembali. Kamu perlu membuat pengajuan baru jika masih ingin meminjam barang."
            confirm-label="Ya, Batal"
            cancel-label="Kembali"
            danger
            :loading="cancelling"
            loading-label="Membatalkan..."
            @confirm="confirmCancel"
        >
            <p v-if="cancelError" class="rounded-xl bg-red-50 px-4 py-2 text-sm text-red-600 dark:bg-red-500/10 dark:text-red-400">
                {{ cancelError }}
            </p>
        </ConfirmDialog>

        <!-- Modal Ubah Tanggal -->
        <UbahTanggalModal :open="showUbahTanggal" :peminjaman="peminjaman" @close="closeUbahTanggal" @saved="closeUbahTanggal" />
    </div>
</template>
