<script setup lang="ts">
import { computed, ref } from "vue";
import UserLayout from "@/Layouts/UserLayouts/index.vue";
import { Head, Link, router } from "@inertiajs/vue3";
import PageHero from "@/Components/Hero/PageHero.vue";
import AlertCard from "@/Components/Card/AlertCard.vue";
import InputLabel from "@/Components/Select/InputLabel.vue";
import InputError from "@/Components/Input/InputError.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import ConfirmDialog from "@/Components/Modal/ConfirmDialog.vue";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/Components/Select";
import { PackageOpen } from "lucide-vue-next";
import { useUserRoute } from "@/composables/useUserRoute";
import { useAjuan, MAX_WORDS } from "../composables/useAjuan";
import ItemsPanel from "./ItemsPanel.vue";
import UploadPendukung from "./UploadPendukung.vue";
import PilihTanggal from "./PilihTanggal.vue";
import UndoToast from "@/Components/Toast/UndoToast.vue";
import { useUndoHapus, UNDO_DURATION } from "@/composables/useUndoHapus";

const to = useUserRoute();

const {
    items,
    ubahJumlah,
    kosongkan,
    form,
    range,
    minDate,
    onRangeUpdate,
    butuhFilePendukung,
    fileError,
    pilihFile,
    hapusFile,
    wordCount,
    limitWords,
    itemsError,
    submit,
} = useAjuan();

const {
    undoOpen,
    undoToken,
    undoMessage,
    hapusDenganUrungkan,
    urungkan,
    selesai,
} = useUndoHapus();

// Jumlah minimal 1: ketikan 0 atau kosong dikembalikan ke 1, jadi tidak ada
// jalur hapus lewat kolom angka (hapus hanya lewat ikon sampah di stepper).
function aturJumlah(barangId: number, jumlah: number) {
    const nilai = Number.isNaN(jumlah) ? 1 : Math.max(1, jumlah);
    ubahJumlah(barangId, nilai);
}

const totalKuantitas = computed(() => items.value.reduce((sum, i) => sum + i.jumlah, 0));

// Konfirmasi sebelum membatalkan pengajuan: kosongkan keranjang lalu
// kembali ke katalog supaya daftar "diajukan" di halaman Alat & Bahan ikut bersih.
const konfirmasiBatal = ref(false);

function batalkanPengajuan() {
    kosongkan();
    router.visit(to("alat-bahan"));
}
</script>

<template>
    <UserLayout>
        <Head title="Ajukan Peminjaman" />

        <div class="font-sans space-y-6">
            <PageHero
                breadcrumb="Ajukan Peminjaman › Konfirmasi"
                :parent-href="to('alat-bahan')"
                title="Ajukan Peminjaman"
                subtitle="Periksa barang yang diajukan, lalu lengkapi kegiatan dan tanggalnya."
                variant="compact"
            />

            <div class="grid min-w-0 gap-5 lg:grid-cols-[minmax(0,1fr)_360px] lg:items-start">
                <!-- Kiri: daftar barang dari keranjang -->
                <div class="min-w-0 space-y-3">
                    <ItemsPanel :items="items" @remove="hapusDenganUrungkan" @jumlah="aturJumlah" />

                    <Link
                        :href="to('alat-bahan')"
                        class="inline-flex items-center gap-2 rounded-lg border border-border bg-card px-4 py-2.5 text-xs font-medium text-foreground transition-colors hover:bg-muted"
                    >
                        <span aria-hidden="true">+</span>
                        Tambah
                    </Link>
                </div>

                <!-- Kanan: form pengajuan -->
                <section class="min-w-0 space-y-4 rounded-xl border border-border bg-card p-4 sm:p-5">
                    <!-- Keranjang kosong: arahkan kembali ke katalog -->
                    <div v-if="items.length === 0" class="flex flex-col items-center gap-2 py-8 text-center">
                        <PackageOpen class="h-8 w-8 text-muted-foreground" aria-hidden="true" />
                        <p class="text-xs text-muted-foreground">Belum ada barang dipilih. Tambahkan barang dulu dari katalog.</p>
                        <Link
                            :href="to('alat-bahan')"
                            class="mt-1 rounded-lg bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] px-4 py-2 text-xs font-semibold text-white transition hover:brightness-110"
                        >
                            Pilih Barang
                        </Link>
                    </div>

                    <form v-else id="form-ajukan" novalidate class="space-y-4" @submit.prevent="submit">
                        <div>
                            <InputLabel for="kegiatan" value="Kegiatan" required />
                            <Select v-model="form.tujuan" name="tujuan">
                                <SelectTrigger id="kegiatan" class="mt-1.5 !text-sm bg-muted dark:bg-muted">
                                    <SelectValue placeholder="Pilih kegiatan" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="praktikum">Praktikum</SelectItem>
                                    <SelectItem value="penelitian">Penelitian</SelectItem>
                                    <SelectItem value="workshop">Workshop</SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="form.errors.tujuan" />

                            <AlertCard variant="amber" rounded="xl" padding="p-3" class="mt-3 text-sm">
                                <p class="font-medium">Ketentuan:</p>
                                <p class="mt-1">
                                    Jangka waktu peminjaman ditetapkan berdasarkan jenis kegiatan. Peminjaman untuk kegiatan
                                    <strong>Praktikum</strong> berlaku paling lama 1 (satu) hari, untuk kegiatan
                                    <strong>Penelitian</strong> paling lama 3 (tiga) bulan, sedangkan untuk kegiatan
                                    <strong>Workshop</strong> tidak dikenakan batas waktu peminjaman.
                                </p>
                            </AlertCard>
                        </div>

                        <div>
                            <!-- Label dihubungkan ke kotak "Pinjam" pada PilihTanggal -->
                            <InputLabel for="tanggal-pinjam" value="Tanggal Peminjaman" required />
                            <div class="mt-1.5">
                                <PilihTanggal
                                    :model-value="range"
                                    :tujuan="form.tujuan"
                                    :min-value="minDate"
                                    @update:model-value="onRangeUpdate"
                                />
                            </div>
                            <InputError :message="form.errors.tanggal_pinjam" />
                            <InputError :message="form.errors.tanggal_rencana_kembali" />
                        </div>

                        <UploadPendukung
                            v-if="butuhFilePendukung"
                            :file="form.file_pendukung"
                            :error="fileError ?? (form.errors as Record<string, string>).file_pendukung ?? null"
                            @change="pilihFile"
                            @remove="hapusFile()"
                        />

                        <div>
                            <InputLabel for="catatan" value="Keperluan" required />
                            <textarea
                                id="catatan"
                                name="catatan"
                                v-model="form.catatan"
                                rows="6"
                                required
                                placeholder="Contoh: Menguji rangkaian sensor dan perangkat jaringan, merakit alat, serta mempraktikkan materi untuk kegiatan praktikum, penelitian, atau workshop sesuai kebutuhan."
                                class="mt-1.5 block w-full resize-none rounded-lg border border-input bg-muted px-3 py-2 text-sm text-foreground transition-colors placeholder:text-muted-foreground focus:border-[#2B4770] focus:outline-none focus:ring-0"
                                @input="limitWords"
                            />
                            <!-- Pesan error (kiri) dan hitungan kata (kanan) satu baris, tepat di bawah kotak -->
                            <div class="mt-1 flex items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <InputError :message="form.errors.catatan" class="!mt-0" />
                                </div>
                                <div
                                    class="shrink-0 text-xs tabular-nums"
                                    :class="wordCount >= MAX_WORDS ? 'text-red-600 dark:text-red-400' : 'text-muted-foreground'"
                                >
                                    {{ wordCount }} / {{ MAX_WORDS }} kata
                                </div>
                            </div>
                            <InputError :message="itemsError" />
                        </div>

                        <!-- Desktop (lg ke atas): total dan tombol tetap di dalam kartu form -->
                        <div class="hidden items-center justify-between border-t border-border pt-3 text-xs lg:flex">
                            <span class="text-muted-foreground">Total</span>
                            <span class="font-medium tabular-nums text-foreground">
                                {{ items.length }} barang · {{ totalKuantitas }} unit
                            </span>
                        </div>

                        <div class="hidden justify-end gap-2 lg:flex">
                            <button
                                type="button"
                                :disabled="form.processing"
                                class="inline-flex items-center justify-center gap-2 rounded-md bg-red-50 px-4 py-2 text-xs font-semibold text-red-600 transition duration-150 ease-in-out hover:bg-red-100 focus:outline-none focus:ring-2 focus:ring-red-400/50 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-red-500/10 dark:text-red-400 dark:hover:bg-red-500/20"
                                @click="konfirmasiBatal = true"
                            >
                                Batal
                            </button>

                            <PrimaryButton
                                :disabled="form.processing"
                                :show-icon="true"
                                class="bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] !text-white transition hover:brightness-110"
                            >
                                {{ form.processing ? "Mengirim..." : "Ajukan" }}
                            </PrimaryButton>
                        </div>
                    </form>
                </section>
            </div>

            <div
                v-if="items.length > 0"
                class="sticky bottom-[max(0.75rem,env(safe-area-inset-bottom))] z-20 flex items-center gap-3 rounded-xl border border-border bg-card p-3 shadow-lg lg:hidden"
            >
                <div class="min-w-0 flex-1 text-xs leading-tight text-muted-foreground">
                    Total
                    <span class="mt-0.5 block truncate text-sm font-medium tabular-nums text-foreground">
                        {{ items.length }} barang · {{ totalKuantitas }} unit
                    </span>
                </div>

                <button
                    type="button"
                    :disabled="form.processing"
                    class="inline-flex min-h-11 items-center justify-center rounded-md bg-red-50 px-4 text-xs font-semibold text-red-600 transition duration-150 ease-in-out hover:bg-red-100 focus:outline-none focus:ring-2 focus:ring-red-400/50 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-red-500/10 dark:text-red-400 dark:hover:bg-red-500/20"
                    @click="konfirmasiBatal = true"
                >
                    Batal
                </button>

                <PrimaryButton
                    type="button"
                    :disabled="form.processing"
                    :show-icon="true"
                    class="min-h-11 bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] !text-white transition hover:brightness-110"
                    @click="submit"
                >
                    {{ form.processing ? "Mengirim..." : "Kirim" }}
                </PrimaryButton>
            </div>
        </div>

        <UndoToast
            :open="undoOpen"
            :token="undoToken"
            :message="undoMessage"
            :duration="UNDO_DURATION"
            @undo="urungkan"
            @dismiss="selesai"
        />

        <ConfirmDialog
            v-model:open="konfirmasiBatal"
            title="Batalkan pengajuan?"
            :description="`${items.length} barang yang diajukan akan dihapus dari daftar. Kamu perlu memilih barang lagi jika masih ingin meminjam.`"
            confirm-label="Ya, Batalkan"
            cancel-label="Tidak"
            danger
            @confirm="batalkanPengajuan"
        />
    </UserLayout>
</template>
