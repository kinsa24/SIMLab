<script setup lang="ts">
import { computed, ref, watch } from "vue";
import Modal from "@/Components/Modal/Modal.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import SecondaryButton from "@/Components/Button/SecondaryButton.vue";
import ScrollHintBar from "@/Components/Table/ScrollHintBar.vue";
import { useHorizontalScroll } from "@/composables/useHorizontalScroll";
import { useImportBarang, type ImportStatus } from "./composables/useImportBarang";

const props = defineProps<{ open: boolean }>();
const emit = defineEmits<{ (e: "close"): void }>();

const {
    file,
    loading,
    submitting,
    rows,
    decisions,
    ringkasan,
    jumlahBarangBaru,
    jumlahFotoDiperbarui,
    jumlahDiproses,
    onFileChange,
    preview,
    submit,
    reset,
} = useImportBarang(() => emit("close"));

const labelTombol = computed(() => {
    if (jumlahBarangBaru.value > 0 && jumlahFotoDiperbarui.value > 0) {
        return `Daftarkan ${jumlahBarangBaru.value} barang baru & perbarui ${jumlahFotoDiperbarui.value} foto`;
    }

    if (jumlahBarangBaru.value > 0) {
        return `Daftarkan ${jumlahBarangBaru.value} barang baru`;
    }

    if (jumlahFotoDiperbarui.value > 0) {
        return `Perbarui ${jumlahFotoDiperbarui.value} foto barang`;
    }

    return "Tidak ada perubahan untuk disimpan";
});

// Bersihkan state setiap modal ditutup
watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) reset();
    },
);

const statusLabel: Record<ImportStatus, string> = {
    baru: "Baru",
    ada: "Sudah ada",
    mirip: "Mirip",
    duplikat_file: "Duplikat di file",
    invalid: "Tidak valid",
};

const statusClass: Record<ImportStatus, string> = {
    baru: "bg-green-50 text-green-700 dark:bg-green-500/15 dark:text-green-400",
    ada: "bg-gray-100 text-gray-600 dark:bg-white/5 dark:text-gray-400",
    mirip: "bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400",
    duplikat_file: "bg-gray-100 text-gray-600 dark:bg-white/5 dark:text-gray-400",
    invalid: "bg-red-50 text-red-700 dark:bg-red-500/15 dark:text-red-400",
};

const summaryOrder: ImportStatus[] = ["baru", "mirip", "ada", "duplikat_file", "invalid"];

// Indikator scroll horizontal untuk pratinjau tabel import di layar kecil.
const scrollEl = ref<HTMLElement | null>(null);
const { canScroll, thumbWidth, thumbLeft, updateScroll } = useHorizontalScroll(scrollEl);
</script>

<template>
    <Modal :open="open" max-width="max-w-4xl" @close="emit('close')">
        <h2 class="mb-4 text-base sm:text-lg font-semibold text-gray-900 dark:text-gray-100">Import Barang dari Excel</h2>

        <!-- Tahap 1: pilih file -->
        <div v-if="rows.length === 0" class="space-y-4">
            <!-- <p class="text-sm text-gray-600 dark:text-gray-400">
                Kolom yang dibaca:
                <b>Barang, Jenis, Kategori, Satuan, Laboratorium</b>, dan <b>Spesifikasi</b> (opsional). Isi Jenis, Kategori, Satuan, dan
                Laboratorium harus sama dengan yang sudah terdaftar di Master Data. Kode barang dibuat otomatis dan stok awal 0.
            </p> -->
            <!-- <p class="text-xs text-gray-500 dark:text-gray-400">
                Pencocokan nama bersifat longgar: huruf besar/kecil, tanda baca, dan spasi ganda diabaikan (mis. "Arduino-Uno." dianggap
                sama dengan "arduino uno").
            </p> -->

            <p class="text-xs text-gray-500 dark:text-gray-400">
                Kolom <b>Gambar</b> opsional: tempel gambar langsung di sel (file harus .xlsx). Gambar terbaca otomatis dan maksimal 5 MB
                per gambar.
            </p>

            <input
                type="file"
                accept=".xlsx,.xls"
                class="block w-full rounded-lg border border-gray-300 text-sm text-gray-700 file:mr-3 file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm dark:border-gray-700 dark:text-gray-300 dark:file:bg-gray-800"
                @change="onFileChange"
            />

            <div class="flex justify-end gap-3 pt-2">
                <SecondaryButton
                    class="bg-gray-200 hover:!bg-red-500/10 hover:!text-red-600 dark:bg-gray-800 dark:hover:!bg-red-500/15 dark:hover:!text-red-400"
                    @click="emit('close')"
                    >Batal</SecondaryButton
                >
                <PrimaryButton
                    type="button"
                    :disabled="!file || loading"
                    class="bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] !text-white transition hover:brightness-110"
                    @click="preview"
                >
                    {{ loading ? "Memeriksa..." : "Periksa File" }}
                </PrimaryButton>
            </div>
        </div>

        <!-- Tahap 2: pratinjau -->
        <div v-else class="space-y-4">
            <div class="flex flex-wrap gap-2">
                <span
                    v-for="status in summaryOrder"
                    :key="status"
                    class="rounded-full px-3 py-1 text-xs font-medium"
                    :class="statusClass[status]"
                >
                    {{ statusLabel[status] }}: {{ ringkasan[status] }}
                </span>
            </div>

            <p v-if="ringkasan.mirip > 0" class="text-xs text-amber-700 dark:text-amber-400">
                Baris "Mirip" bisa jadi salah ketik atau barang yang memang berbeda. Pilih "Daftarkan" jika memang barang baru; bawaan
                pilihannya "Lewati".
            </p>

            <div
                ref="scrollEl"
                class="max-h-[50vh] overflow-auto rounded-lg border border-gray-200 dark:border-gray-700"
                @scroll.passive="updateScroll"
            >
                <table class="w-full min-w-[820px] table-fixed text-left text-[13px]">
                    <thead
                        class="sticky top-0 bg-gray-50 text-sm font-semibold text-gray-600 [&_th]:font-semibold dark:bg-gray-800 dark:text-gray-300"
                    >
                        <tr>
                            <th class="w-[7%] border-b border-gray-300 px-4 py-3 dark:border-gray-600">Baris</th>
                            <th class="w-[8%] border-b border-gray-300 px-4 py-3 dark:border-gray-600">Gambar</th>
                            <th class="w-[21%] border-b border-gray-300 px-4 py-3 dark:border-gray-600">Nama</th>
                            <th class="w-[13%] border-b border-gray-300 px-4 py-3 dark:border-gray-600">Jenis</th>
                            <th class="w-[13%] border-b border-gray-300 px-4 py-3 dark:border-gray-600">Kategori</th>
                            <th class="w-[11%] border-b border-gray-300 px-4 py-3 dark:border-gray-600">Satuan</th>
                            <th class="w-[11%] border-b border-gray-300 px-4 py-3 dark:border-gray-600">Lab</th>
                            <th class="w-[16%] border-b border-gray-300 px-4 py-3 dark:border-gray-600">Status</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-700 dark:text-gray-300">
                        <tr
                            v-for="(row, i) in rows"
                            :key="row.baris"
                            class="border-b border-gray-300 last:border-b-0 dark:border-gray-600"
                            :class="[
                                i % 2 === 0
                                    ? 'bg-gray-100 hover:bg-gray-200/70 dark:bg-white/[0.04] dark:hover:bg-white/[0.08]'
                                    : 'hover:bg-gray-100 dark:hover:bg-white/[0.04]',
                            ]"
                        >
                            <td class="border-b border-gray-300 px-4 py-3.5 dark:border-gray-600">{{ row.baris }}</td>
                            <td class="border-b border-gray-300 px-4 py-3.5 dark:border-gray-600">
                                <img
                                    v-if="row.gambar_url"
                                    :src="row.gambar_url"
                                    alt="Gambar baris"
                                    class="h-9 w-9 rounded-md object-cover"
                                />
                                <span v-else class="text-gray-400 dark:text-gray-500">—</span>
                            </td>
                            <td class="border-b border-gray-300 px-4 py-3.5 dark:border-gray-600">{{ row.nama_barang }}</td>
                            <td class="border-b border-gray-300 px-4 py-3.5 dark:border-gray-600">{{ row.jenis }}</td>
                            <td class="border-b border-gray-300 px-4 py-3.5 dark:border-gray-600">{{ row.kategori }}</td>
                            <td class="border-b border-gray-300 px-4 py-3.5 dark:border-gray-600">{{ row.satuan }}</td>
                            <td class="border-b border-gray-300 px-4 py-3.5 dark:border-gray-600">{{ row.laboratorium }}</td>
                            <td class="border-b border-gray-300 px-4 py-3.5 align-top dark:border-gray-600">
                                <span class="rounded-full px-2 py-0.5 text-xs" :class="statusClass[row.status]">
                                    {{ statusLabel[row.status] }}
                                </span>
                                <p v-if="row.pesan" class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    {{ row.pesan }}
                                </p>
                                <select
                                    v-if="row.status === 'mirip'"
                                    v-model="decisions[row.baris]"
                                    class="mt-1 block rounded-md border border-gray-300 bg-white px-2 py-1 text-xs dark:border-gray-700 dark:bg-gray-900"
                                >
                                    <option value="lewati">Lewati</option>
                                    <option value="daftar">Daftarkan sebagai barang baru</option>
                                </select>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <ScrollHintBar :visible="canScroll" :thumb-width="thumbWidth" :thumb-left="thumbLeft" />

            <div class="flex justify-end gap-3 pt-2">
                <SecondaryButton
                    class="bg-gray-200 hover:!bg-red-500/10 hover:!text-red-600 dark:bg-gray-800 dark:hover:!bg-red-500/15 dark:hover:!text-red-400"
                    @click="reset"
                    >Ganti File</SecondaryButton
                >
                <PrimaryButton
                    type="button"
                    :disabled="jumlahDiproses === 0 || submitting"
                    class="bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] !text-white transition hover:brightness-110"
                    @click="submit"
                >
                    {{ submitting ? "Menyimpan..." : labelTombol }}
                </PrimaryButton>
            </div>
        </div>
    </Modal>
</template>
