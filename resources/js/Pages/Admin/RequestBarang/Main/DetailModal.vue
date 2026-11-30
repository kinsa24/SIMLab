<script setup lang="ts">
import { computed, onMounted, onUnmounted } from "vue";
import Modal from "@/Components/Modal/Modal.vue";
import AlertCard from "@/Components/Card/AlertCard.vue";
import AuditLabel from "@/Components/Audit/AuditLabel.vue";
import InputLabel from "@/Components/Select/InputLabel.vue";
import RequestStatusBadge from "@/Components/Badge/RequestStatusBadge.vue";
import {
    AlertTriangle,
    BookmarkCheck,
    CalendarDays,
    Check,
    CircleCheck,
    GraduationCap,
    Inbox,
    ListOrdered,
    LoaderCircle,
    Package,
    PackageCheck,
    Tag,
    User,
    X,
} from "lucide-vue-next";
import { formatTanggalWaktu } from "@/utils/date";
import { rolePeminjamLabel } from "@/composables/usePeminjaman";
import type { RequestBarang } from "@/types/models";
import type { BarangSerupa } from "../composables/useRequestBarangAdmin";

const props = defineProps<{
    open: boolean;
    detail: RequestBarang | null;
    serupa: BarangSerupa[];
    loading: boolean;
    error: string | null;
    catatan: string;
    decisionError: string | null;
    approving: boolean;
    rejecting: boolean;
    markingTersedia: boolean;
    kebutuhanLabel: (value?: string | null) => string;
}>();

const emit = defineEmits<{
    (e: "close"): void;
    (e: "update:catatan", value: string): void;
    (e: "approve"): void;
    (e: "reject"): void;
    (e: "tersedia"): void;
}>();

// Aksi hanya tersedia untuk request yang masih menunggu.
const bisaDiputuskan = computed(() => props.detail?.status === "menunggu");

const fotoUrl = computed(() => (props.detail ? stafPath(`/request-barang/${props.detail.id}/foto`) : ""));

const namaSerupa = computed(() => props.serupa.map((s) => s.nama_barang).join(", "));

// Tutup dengan Esc (klik luar & tombol X ditangani Modal).
function onKeydown(event: KeyboardEvent) {
    if (event.key === "Escape" && props.open) {
        emit("close");
    }
}

onMounted(() => window.addEventListener("keydown", onKeydown));
onUnmounted(() => window.removeEventListener("keydown", onKeydown));

const sectionTitle = "text-[11px] font-medium uppercase tracking-wider text-gray-400 dark:text-gray-400";
const blockClass =
    "rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm leading-relaxed text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300";
const blockLabel = "font-bold text-gray-800 dark:text-white/90";
const dtClass = "flex items-center gap-1.5 text-[12px] text-gray-500 dark:text-gray-400";
// pl-5 (20px) menyamakan awal data dengan awal teks label, bukan dengan ikon.
const ddClass = "mt-1.5 break-words pl-5 text-[13px] font-medium leading-snug text-gray-800 dark:text-white/90";
const subClass = "mt-0.5 pl-5 text-[11px] leading-snug text-gray-500 dark:text-gray-400";
</script>

<template>
    <Modal
        :open="open && !!detail"
        max-width="max-w-2xl"
        panel-class="rounded-xl border border-gray-200 bg-white shadow-xl dark:border-gray-700 dark:bg-gray-900"
        body-class="p-0"
        overlay-class="fixed inset-0 z-50 overflow-y-auto bg-black/40 px-3 py-4 sm:px-4 sm:py-8"
        @close="emit('close')"
    >
        <template v-if="detail">
            <!-- Header -->
            <div
                class="flex items-start gap-3 border-b border-gray-100 px-4 py-4 sm:items-center sm:gap-4 sm:px-6 sm:py-4 dark:border-gray-800"
            >
                <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400"
                    aria-hidden="true"
                >
                    <Inbox class="h-5 w-5" />
                </div>

                <div class="min-w-0 flex-1">
                    <h2 class="text-base font-semibold text-gray-800 sm:text-lg dark:text-white/90">Detail Request Barang</h2>
                    <p class="mt-0.5 text-xs text-gray-500 sm:text-sm dark:text-gray-400">
                        Tinjau pengajuan barang yang belum ada di katalog.
                    </p>
                </div>

                <!-- Aksi: Tutup -->
                <div class="-mr-1 flex shrink-0 items-center gap-0.5 sm:-mr-2 sm:gap-1">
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

            <!-- Memuat -->
            <div v-if="loading" class="flex items-center justify-center gap-2 px-6 py-14 text-sm text-gray-500 dark:text-gray-400">
                <LoaderCircle class="h-4 w-4 animate-spin" aria-hidden="true" />
                Memuat detail...
            </div>

            <!-- Gagal memuat -->
            <div v-else-if="error" class="px-4 pt-5 pb-5 sm:px-6">
                <AlertCard variant="red" class="text-xs">{{ error }}</AlertCard>
            </div>

            <template v-else>
                <!-- Informasi Request: 3 kolom; kolom kiri paling lebar, kanan paling sempit -->
                <div class="px-4 pt-5 sm:px-6">
                    <p :class="sectionTitle">Informasi Request</p>

                    <dl
                        class="mt-2 grid grid-cols-2 gap-x-6 gap-y-5 rounded-xl border border-gray-200 px-5 py-4 sm:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_minmax(0,0.8fr)] dark:border-gray-800"
                    >
                        <!-- Baris 1: Pengaju | Barang | Jumlah -->
                        <div class="min-w-0">
                            <dt :class="dtClass">
                                <User class="size-3.5 shrink-0" aria-hidden="true" />
                                Pengaju
                            </dt>
                            <dd :class="ddClass">{{ detail.user?.nama_lengkap ?? "-" }}</dd>
                            <p :class="subClass">{{ rolePeminjamLabel(detail.user?.role) }}</p>
                        </div>

                        <div class="min-w-0">
                            <dt :class="dtClass">
                                <Package class="size-3.5 shrink-0" aria-hidden="true" />
                                Barang
                            </dt>
                            <dd :class="ddClass">{{ detail.nama_barang }}</dd>
                        </div>

                        <div class="min-w-0">
                            <dt :class="dtClass">
                                <ListOrdered class="size-3.5 shrink-0" aria-hidden="true" />
                                Jumlah
                            </dt>
                            <dd :class="[ddClass, 'tabular-nums']">{{ detail.jumlah }}</dd>
                        </div>

                        <!-- Baris 2: Jenis | Kebutuhan | Status -->
                        <div class="min-w-0">
                            <dt :class="dtClass">
                                <Tag class="size-3.5 shrink-0" aria-hidden="true" />
                                Jenis
                            </dt>
                            <dd :class="ddClass">{{ detail.jenis?.nama_jenis ?? "-" }}</dd>
                        </div>

                        <div class="min-w-0">
                            <dt :class="dtClass">
                                <BookmarkCheck class="size-3.5 shrink-0" aria-hidden="true" />
                                Kebutuhan
                            </dt>
                            <dd :class="ddClass">{{ kebutuhanLabel(detail.kebutuhan) }}</dd>
                        </div>

                        <div class="min-w-0">
                            <dt :class="dtClass">
                                <CircleCheck class="size-3.5 shrink-0" aria-hidden="true" />
                                Status
                            </dt>
                            <dd class="mt-1.5">
                                <RequestStatusBadge :status="detail.status" />
                            </dd>
                        </div>

                        <!-- Baris 3: Diajukan | Mata kuliah (hanya praktikum) -->
                        <div class="min-w-0">
                            <dt :class="dtClass">
                                <CalendarDays class="size-3.5 shrink-0" aria-hidden="true" />
                                Diajukan
                            </dt>
                            <dd :class="[ddClass, 'tabular-nums']">{{ formatTanggalWaktu(detail.created_at) }}</dd>
                        </div>

                        <div v-if="detail.kebutuhan === 'praktikum'" class="min-w-0 sm:col-span-2">
                            <dt :class="dtClass">
                                <GraduationCap class="size-3.5 shrink-0" aria-hidden="true" />
                                Mata kuliah
                            </dt>
                            <dd :class="ddClass">{{ detail.mata_kuliah || "-" }}</dd>
                        </div>
                    </dl>
                </div>

                <!-- Foto Barang (disembunyikan bila tidak ada) -->
                <div v-if="detail.foto" class="px-4 pt-4 sm:px-6">
                    <p :class="sectionTitle">Foto Barang</p>
                    <img
                        :src="fotoUrl"
                        alt="Foto barang"
                        class="mt-2 max-h-64 w-full rounded-xl border border-gray-200 bg-gray-50 object-contain dark:border-gray-800 dark:bg-gray-800"
                    />
                </div>

                <!-- Spesifikasi (disembunyikan bila kosong) -->
                <div v-if="detail.spesifikasi" class="px-4 pt-4 sm:px-6">
                    <div :class="blockClass">
                        <span :class="blockLabel">Spesifikasi:</span>
                        {{ detail.spesifikasi }}
                    </div>
                </div>

                <!-- Keterangan (disembunyikan bila kosong) -->
                <div v-if="detail.keterangan" class="px-4 pt-4 sm:px-6">
                    <div :class="blockClass">
                        <span :class="blockLabel">Keterangan:</span>
                        {{ detail.keterangan }}
                    </div>
                </div>

                <!-- Cek ketersediaan (katalog inventaris) -->
                <!-- <div class="px-4 pt-4 sm:px-6">
                    <p :class="sectionTitle">Cek ketersediaan</p>

                    <div class="mt-2 rounded-xl border border-gray-200 px-4 py-3 dark:border-gray-800">
                        <p class="text-[12px] font-medium text-gray-700 dark:text-gray-200">Katalog inventaris</p>

                        <div v-if="serupa.length" class="mt-2 flex items-start gap-2 text-[12px] text-amber-700 dark:text-amber-400">
                            <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                            <span>
                                Barang serupa sudah ada di katalog: <strong>{{ namaSerupa }}</strong
                                >. Pastikan bukan duplikat.
                            </span>
                        </div>

                        <div v-else class="mt-2 flex items-center gap-2 text-[12px] text-emerald-700 dark:text-emerald-400">
                            <Check class="h-4 w-4 shrink-0" aria-hidden="true" />
                            <span>Belum ada di katalog.</span>
                        </div>
                    </div>

                </div> -->

                <div class="px-4 pt-4 pb-5 sm:px-6">
                    <template v-if="bisaDiputuskan">
                        <InputLabel for="catatan_admin" value="Catatan admin" />
                        <textarea
                            id="catatan_admin"
                            :value="catatan"
                            rows="3"
                            placeholder="Catatan untuk pengaju (wajib saat menolak)"
                            class="mt-1.5 block w-full resize-none rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                            @input="emit('update:catatan', ($event.target as HTMLTextAreaElement).value)"
                        />
                        <p v-if="decisionError" class="mt-2 text-xs text-red-600 dark:text-red-400">
                            {{ decisionError }}
                        </p>
                    </template>

                    <template v-else>
                        <p :class="sectionTitle">Catatan</p>
                        <div :class="[blockClass, 'mt-2']">{{ detail.catatan_admin || "-" }}</div>
                        <p class="mt-2 text-[11px] text-gray-500 dark:text-gray-400">
                            Diputuskan oleh {{ detail.pemutus?.nama_lengkap ?? "-"
                            }}<template v-if="detail.diputuskan_pada"> pada {{ formatTanggalWaktu(detail.diputuskan_pada) }}</template
                            >.
                        </p>
                    </template>
                </div>

                <!-- Footer (hanya tombol aksi; tampil bila request masih menunggu) -->
                <div
                    v-if="bisaDiputuskan"
                    class="flex flex-col-reverse gap-3 border-t border-gray-100 bg-gray-50 px-4 py-4 sm:flex-row sm:justify-end sm:px-6 dark:border-gray-800 dark:bg-white/[0.02]"
                >
                    <button
                        type="button"
                        :disabled="rejecting || approving || markingTersedia"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-md bg-red-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition duration-150 ease-in-out hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-400/50 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto"
                        @click="emit('reject')"
                    >
                        <X class="size-4 shrink-0" aria-hidden="true" />
                        {{ rejecting ? "Memproses..." : "Tolak" }}
                    </button>

                    <button
                        type="button"
                        :disabled="markingTersedia || approving || rejecting"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold text-gray-700 shadow-sm transition duration-150 ease-in-out hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-gray-400/50 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800"
                        @click="emit('tersedia')"
                    >
                        <PackageCheck class="size-4 shrink-0" aria-hidden="true" />
                        {{ markingTersedia ? "Memproses..." : "Tandai Tersedia" }}
                    </button>

                    <button
                        type="button"
                        :disabled="approving || rejecting || markingTersedia"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-md !bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] !text-white px-4 py-2 text-xs font-semibold shadow-sm transition duration-150 ease-in-out hover:brightness-110 focus:outline-none focus:ring-2 focus:ring-gray-400/50 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto"
                        @click="emit('approve')"
                    >
                        <Check class="size-4 shrink-0" aria-hidden="true" />
                        {{ approving ? "Memproses..." : "Setujui" }}
                    </button>
                </div>

                <div class="px-4 pb-4 sm:px-6">
                    <AuditLabel tipe="request_barangs" :id="detail?.id ?? null" transaksi />
                </div>
            </template>
        </template>
    </Modal>
</template>
