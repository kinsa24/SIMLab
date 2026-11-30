<script setup lang="ts">
import { computed, toRef } from "vue";
import Modal from "@/Components/Modal/Modal.vue";
import DataTable from "@/Components/Table/DataTable.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import SecondaryButton from "@/Components/Button/SecondaryButton.vue";
import AuditLabel from "@/Components/Audit/AuditLabel.vue";
import { X, AlertTriangle, Info, Undo2, User, BookmarkCheck, ListOrdered, Boxes, CalendarDays, CalendarCheck } from "lucide-vue-next";
import { formatTanggalWaktu } from "@/utils/date";
import { formatPeriodePeminjaman, peminjamanTujuanLabel } from "@/composables/usePeminjaman";
import { usePengembalianDetail } from "../composables/usePengembalianDetail";
import ProsesPengembalianRow from "./ProsesPengembalianRow.vue";
import JumlahStepper from "./JumlahStepper.vue";
import FilterDropdown from "@/Components/Select/FilterDropdown.vue";
import type { Peminjaman } from "@/types/models";
import type { KondisiKembali } from "../composables/usePengembalianDetail";

const props = defineProps<{
    open: boolean;
    row: Peminjaman | null;
}>();

const emit = defineEmits<{
    (e: "close"): void;
}>();

const { returnItems, formItems, isSubmitting, hasError, isEmpty, serverErrorMessages, setKondisi, setJumlahKondisi, submit } =
    usePengembalianDetail(toRef(props, "row"), () => emit("close"));

const kondisiOptions: { id: KondisiKembali; label: string }[] = [
    { id: "baik", label: "Baik" },
    { id: "rusak", label: "Rusak" },
];

// jumlah_item hanya menghitung baris barang, volume menjumlahkan kuantitas tiap barang.
const totalVolume = computed(() => (props.row?.details ?? []).reduce((total, item) => total + item.jumlah, 0));

function onKondisi(index: number, value: number | string) {
    setKondisi(index, String(value) as KondisiKembali);
}

const sectionTitle = "text-[11px] font-medium uppercase tracking-wider text-gray-400 dark:text-gray-400";
const dtClass = "flex items-center gap-1.5 text-[12px] text-gray-500 dark:text-gray-400";
// pl-5 (20px) menyamakan awal data dengan awal teks label, bukan dengan ikon.
const ddClass = "mt-1.5 break-words pl-5 text-[13px] font-medium leading-snug text-gray-800 dark:text-white/90";
</script>

<template>
    <!--
        Catatan overlay: Modal.vue sudah memusatkan panel (flex min-h-full items-center justify-center)
        dan overlay yang menangani scroll, jadi di sini overlay tidak perlu flex lagi.
    -->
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
            <div class="flex items-start gap-3 border-b border-gray-100 px-4 py-4 sm:items-center sm:gap-4 sm:px-8 sm:py-5 dark:border-gray-800">
                <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-cyan-50 text-cyan-700 sm:h-11 sm:w-11 dark:bg-cyan-500/10 dark:text-cyan-400"
                    aria-hidden="true"
                >
                    <Undo2 class="h-5 w-5" />
                </div>

                <div class="min-w-0 flex-1">
                    <h2 class="text-base font-semibold text-gray-800 sm:text-lg dark:text-white/90">Proses Pengembalian</h2>
                    <p class="mt-0.5 text-xs text-gray-500 sm:text-sm dark:text-gray-400">
                        Konfirmasi kondisi barang yang dikembalikan user.
                    </p>
                </div>

                <button
                    type="button"
                    aria-label="Tutup"
                    class="-mr-1 shrink-0 rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-600 sm:-mr-2 dark:hover:bg-gray-800 dark:hover:text-gray-300"
                    @click="emit('close')"
                >
                    <X class="h-5 w-5" />
                </button>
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

            <!-- Daftar Barang -->
            <div class="px-4 pt-5 pb-5 sm:px-8 sm:pt-6 sm:pb-6">
                <p :class="sectionTitle">Daftar Barang</p>

                <!-- DataTable standar proyek; mobile: kartu bertumpuk seperti halaman lain (tabel < md disembunyikan) -->
                <DataTable
                    class="mt-3"
                    min-width="0"
                    :no-overflow-x="true"
                    :columns="[
                        { label: 'No', align: 'center', width: '56px' },
                        { label: 'Nama Barang' },
                        { label: 'Volume', align: 'center', width: '6rem' },
                        { label: 'Kondisi', width: '10rem' },
                    ]"
                    :total="returnItems.length"
                    :current-page="1"
                    :total-pages="1"
                    :per-page="returnItems.length || 1"
                    empty-text="Tidak ada barang untuk dikembalikan."
                >
                    <template #mobile>
                        <div
                            v-for="(item, index) in returnItems"
                            :key="item.id"
                            class="px-4 py-3.5 sm:px-6"
                        >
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

                            <div class="mt-2.5 flex items-center gap-2">
                                <span class="text-[11px] font-medium uppercase tracking-wider text-gray-400 dark:text-gray-400">
                                    Kondisi
                                </span>
                                <FilterDropdown
                                    :model-value="formItems[index]?.kondisi ?? 'baik'"
                                    :options="kondisiOptions"
                                    no-min-width
                                    class="w-32"
                                    @update:model-value="onKondisi(index, $event)"
                                />
                            </div>

                            <JumlahStepper
                                v-if="(formItems[index]?.kondisi ?? 'baik') !== 'baik' && item.jumlah > 1"
                                class="mt-2.5"
                                :item="item"
                                :form="formItems[index]"
                                :disabled="isSubmitting"
                                @set-jumlah="setJumlahKondisi(index, $event)"
                            />
                        </div>
                    </template>

                    <template #body="{ offset }">
                        <ProsesPengembalianRow
                            v-for="(item, index) in returnItems"
                            :key="item.id"
                            :item="item"
                            :index="offset + index"
                            :form="formItems[index]"
                            :disabled="isSubmitting"
                            @set-kondisi="(v) => setKondisi(index, v)"
                            @set-jumlah="(v) => setJumlahKondisi(index, v)"
                        />
                    </template>
                </DataTable>

                <!-- Catatan stok -->
                <div
                    v-if="!isEmpty"
                    class="mt-4 flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-3 text-[12px] leading-relaxed text-amber-900 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-200"
                >
                    <Info class="font-semibold mt-0.5 h-4 w-4 shrink-0" />
                    <p>
                        Barang dengan kondisi <strong>rusak</strong> tidak dikembalikan ke stok sistem.
                        Sisanya otomatis dihitung baik.
                    </p>
                </div>

                <!-- Error server -->
                <div
                    v-if="serverErrorMessages.length"
                    class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-400"
                >
                    <div class="flex items-start gap-2">
                        <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0" />
                        <ul class="space-y-1">
                            <li v-for="(msg, i) in serverErrorMessages" :key="i">{{ msg }}</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Footer: bertumpuk di HP (aksi utama di atas), sejajar kanan di sm ke atas -->
            <div
                class="flex flex-col-reverse gap-3 border-t border-gray-100 bg-gray-50 px-4 py-4 sm:flex-row sm:justify-end sm:px-8 dark:border-gray-800 dark:bg-white/[0.02]"
            >
                <SecondaryButton class="w-full sm:w-auto" :disabled="isSubmitting" @click="emit('close')"> Batal </SecondaryButton>
                <PrimaryButton
                    class="w-full !rounded-lg !bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] !text-white !shadow-sm hover:!brightness-110 sm:w-auto"
                    type="button"
                    :disabled="hasError || isSubmitting || isEmpty"
                    @click="submit"
                >
                    {{ isSubmitting ? "Memproses..." : "Konfirmasi Pengembalian" }}
                </PrimaryButton>
            </div>

            <div class="px-4 pb-4 sm:px-8">
                <AuditLabel tipe="peminjamans" :id="row?.id ?? null" transaksi />
            </div>
        </template>
    </Modal>
</template>
