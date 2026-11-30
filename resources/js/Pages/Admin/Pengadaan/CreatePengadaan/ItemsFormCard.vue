<script setup lang="ts">
import SurfaceCard from "@/Components/Card/SurfaceCard.vue";
import InputError from "@/Components/Input/InputError.vue";
import TextInput from "@/Components/Input/TextInput.vue";
import BarangSearchSelect from "@/Components/Select/BarangSearchSelect.vue";
import NumberStepper from "@/Components/Input/NumberStepper.vue";
import Pagination from "@/Components/Pagination/Pagination.vue";
import ScrollHintBar from "@/Components/Table/ScrollHintBar.vue";
import { useHorizontalScroll } from "@/composables/useHorizontalScroll";
import { Plus } from "lucide-vue-next";
import { computed, ref, toRef, watch, type UnwrapRef } from "vue";
import { usePagination } from "@/composables/usePagination";

interface ItemRow {
    barang_id: number | "";
    jumlah: number | "";
    keterangan: string;
}

const props = defineProps<{
    /** Bentuk minimal: dipakai form Create maupun form edit draft Detail. */
    form: { items: ItemRow[]; errors: { items?: string } };
    barangOptions: UnwrapRef<
        { id: number; kode_barang: string; nama_barang: string; satuan: string; jenis: string; wajibDikembalikan: boolean }[]
    >;
    satuanFor: (barangId: number | "") => string;
}>();

const emit = defineEmits<{
    (e: "addItemRow"): void;
    (e: "removeItemRow", index: number): void;
}>();

const optionOf = (barangId: number | "") => props.barangOptions.find((b) => b.id === barangId) ?? null;

// Opsi dropdown per baris: barang yang sudah terpilih di baris lain disembunyikan
// (kecuali milik baris ini sendiri agar nilai terpilih tetap tampil).
// Saat baris dihapus, barangnya otomatis muncul kembali di dropdown baris lain.
const optionsFor = (index: number) => {
    const terpakai = new Set(props.form.items.filter((it, i) => i !== index && it.barang_id !== "").map((it) => it.barang_id));
    return props.barangOptions.filter((b) => !terpakai.has(b.id));
};

// Barang baru dipilih & jumlah masih kosong → tampilkan 0
const onBarangPick = (index: number, barangId: number | "") => {
    const item = props.form.items[index];
    item.barang_id = barangId;
    if (barangId !== "" && item.jumlah === "") {
        item.jumlah = 0;
    }
};

// Total jumlah seluruh baris (angka saja, baris kosong dihitung 0)
const totalJumlah = computed(() => props.form.items.reduce((sum, item) => sum + (typeof item.jumlah === "number" ? item.jumlah : 0), 0));

// Jenis: alat = biru, bahan = abu-abu tua (placeholder-ish)
const jenisClass = (wajibDikembalikan: boolean) =>
    wajibDikembalikan
        ? "bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400"
        : "bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-300";

// Paginasi klien: 10 baris/halaman — footer hanya muncul saat total > 10
// (composable usePagination + penyesuaian perilaku di bawah)
const { currentPage, totalPages, perPage } = usePagination(toRef(props.form, "items"), 10);
const pagedItems = computed(() => {
    const start = (currentPage.value - 1) * perPage;
    return props.form.items.slice(start, start + perPage).map((item, i) => ({ item, index: start + i }));
});

watch(totalPages, (last) => {
    if (currentPage.value > last) currentPage.value = last;
});

// Baris baru → pindah ke halaman terakhir hanya bila baris itu tidak sendirian
// (mencegah "halaman baru" yang hanya berisi satu baris kosong — data import
// dan tambah manual tetap menyatu dalam satu daftar).
watch(
    () => props.form.items.length,
    (next, prev) => {
        if (prev === undefined || next <= prev) return;
        const page = Math.ceil(next / perPage);
        if (next - (page - 1) * perPage > 1) currentPage.value = page;
    },
);

// Indikator scroll horizontal (mobile) — sama seperti tabel Peminjaman.
const scrollEl = ref<HTMLElement | null>(null);
const { canScroll, thumbWidth, thumbLeft, updateScroll } = useHorizontalScroll(scrollEl);
</script>

<template>
    <SurfaceCard rounded="lg">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-xs sm:text-sm font-semibold uppercase tracking-wider text-gray-400">Daftar Barang</h2>
        </div>

        <InputError :message="form.errors.items" class="mb-3" />

        <div
            ref="scrollEl"
            class="custom-scrollbar overflow-x-auto pb-1"
            @scroll.passive="updateScroll"
        >
            <table class="w-full min-w-[1080px] table-fixed border-collapse text-left text-[13px]">
                <thead>
                    <tr
                        class="border-b border-gray-200 text-sm font-semibold text-gray-600 [&_th]:font-semibold dark:border-gray-800 dark:text-gray-300"
                    >
                        <th class="pb-2 pr-6">Barang</th>
                        <th class="w-[80px] pb-2 pr-3 whitespace-nowrap">Jenis</th>
                        <th class="w-[80px] pb-2 pr-3 whitespace-nowrap">Satuan</th>
                        <th class="w-[104px] pb-2 pr-2 whitespace-nowrap">Jumlah</th>
                        <th class="w-[180px] pb-2 pr-3 whitespace-nowrap">Keterangan</th>
                        <th class="w-16 pb-2"></th>
                    </tr>
                </thead>

                <tbody>
                    <tr
                        v-for="{ item, index } in pagedItems"
                        :key="index"
                        class="border-b border-gray-100 last:border-b-0 dark:border-gray-800/60"
                    >
                        <!-- Barang: dropdown + bisa ketik -->
                        <td class="py-3 pr-6 align-middle">
                            <BarangSearchSelect
                                :model-value="item.barang_id"
                                :barangs="optionsFor(index)"
                                @update:model-value="onBarangPick(index, $event)"
                            />
                            <InputError :message="(form.errors as Record<string, string>)[`items.${index}.barang_id`]" />
                        </td>

                        <!-- Jenis: mengikuti barang -->
                        <td class="py-3 pr-3 align-middle">
                            <span
                                v-if="optionOf(item.barang_id)?.jenis"
                                class="inline-flex h-8 items-center rounded px-2 font-medium whitespace-nowrap"
                                :class="jenisClass(optionOf(item.barang_id)!.wajibDikembalikan)"
                            >
                                {{ optionOf(item.barang_id)!.jenis }}
                            </span>
                            <span v-else class="text-gray-300 dark:text-gray-600">&ndash;</span>
                        </td>

                        <!-- Satuan: mengikuti barang, polos -->
                        <td class="py-3 pr-3 align-middle text-gray-600 dark:text-gray-400">
                            {{ satuanFor(item.barang_id) || "–" }}
                        </td>

                        <!-- Jumlah: stepper seperti stok fisik Stok Opname -->
                        <td class="py-3 pr-2 align-middle">
                            <NumberStepper
                                :id="`jumlah-${index}`"
                                :name="`items[${index}][jumlah]`"
                                v-model="item.jumlah"
                                :min="1"
                                :disabled="item.barang_id === ''"
                                decrease-label="Kurangi jumlah"
                                increase-label="Tambah jumlah"
                            />
                            <InputError :message="(form.errors as Record<string, string>)[`items.${index}.jumlah`]" />
                        </td>

                        <!-- Keterangan: opsional, tampil di lampiran BAST -->
                        <td class="py-3 pr-3 align-middle">
                            <TextInput
                                :id="`keterangan-${index}`"
                                :name="`items[${index}][keterangan]`"
                                v-model="item.keterangan"
                                type="text"
                                class="block w-full text-xs"
                                placeholder="Opsional"
                            />
                            <InputError :message="(form.errors as Record<string, string>)[`items.${index}.keterangan`]" />
                        </td>

                        <!-- Hapus: label teks, hover garis bawah, center, rapat dengan Jumlah -->
                        <td class="w-16 py-3 align-middle text-center">
                            <button
                                type="button"
                                :disabled="form.items.length === 1"
                                class="text-xs text-red-600 transition duration-150 hover:underline disabled:cursor-not-allowed disabled:opacity-40 dark:text-red-400"
                                @click="emit('removeItemRow', index)"
                            >
                                Hapus
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <ScrollHintBar :visible="canScroll" :thumb-width="thumbWidth" :thumb-left="thumbLeft" />

        <!-- Footer: Tambah Baris (kiri) + Total Jumlah (kanan) -->
        <div class="mt-4 flex items-center justify-between gap-4 border-t border-gray-200 pt-4 dark:border-gray-800">
            <button
                type="button"
                @click="emit('addItemRow')"
                class="inline-flex items-center gap-1 text-sm font-semibold text-blue-600 hover:underline sm:text-base dark:text-blue-400"
            >
                <Plus class="size-[1.1em]" />
                Tambah barang
            </button>

            <p class="text-xs whitespace-nowrap text-gray-500 dark:text-gray-400">
                Total Jumlah
                <span class="ml-0.5 font-semibold text-gray-700 dark:text-gray-200">{{ totalJumlah }}</span>
            </p>
        </div>

        <!-- Paginasi (hanya saat baris > 10) -->
        <div v-if="form.items.length > perPage" class="mt-4">
            <Pagination
                :current-page="currentPage"
                :total-pages="totalPages"
                :total="form.items.length"
                :per-page="perPage"
                @update:current-page="currentPage = $event"
            />
        </div>
    </SurfaceCard>
</template>
