<script setup lang="ts">
import { computed, ref, watch } from "vue";
import DataTable from "@/Components/Table/DataTable.vue";
import SearchBar from "@/Components/Search/SearchBar.vue";
import NumberStepper from "@/Components/Input/NumberStepper.vue";
import { hitungSelisih } from "@/utils/stokOpname";
import type { useStokOpnameCreate, CreateDisplayItem } from "../composables/useStokOpnameCreate";

const props = defineProps<{
    form: ReturnType<typeof useStokOpnameCreate>["form"];
    items: CreateDisplayItem[];
    search: string;
}>();

const emit = defineEmits<{
    (e: "update:search", value: string): void;
}>();

// Paginasi klien: 10 baris/halaman — footer hanya muncul saat total > 10
const perPage = 10;
const currentPage = ref(1);
const totalPages = computed(() => Math.max(1, Math.ceil(props.items.length / perPage)));
const pagedItems = computed(() => {
    const start = (currentPage.value - 1) * perPage;
    return props.items.slice(start, start + perPage);
});

watch(
    () => props.search,
    () => {
        currentPage.value = 1;
    },
);

watch(totalPages, (last) => {
    if (currentPage.value > last) currentPage.value = last;
});

// Jarak sel diseragamkan: padding horizontal sama di semua kolom (header & isi).
const cellPad = "!px-3 !py-2.5";
const noPad = "!px-2 !py-2.5";
const barangPad = "!pl-2 !pr-3 !py-2.5";

const columns = [
    { label: "No", align: "center" as const, width: "48px", class: noPad },
    { label: "Barang", class: barangPad },
    { label: "Terpinjam", width: "96px", class: cellPad },
    { label: "Stok Sistem", width: "112px", class: cellPad },
    { label: "Stok Fisik", width: "128px", class: cellPad },
    { label: "Selisih", width: "80px", class: cellPad },
    { label: "Keterangan", width: "220px", class: cellPad },
];

const selisihOf = (item: CreateDisplayItem) => {
    const fisik = Number(item.stok_fisik);
    return hitungSelisih(Number.isNaN(fisik) ? 0 : fisik, item.stok_sistem);
};

const selisihClass = (selisih: number) => {
    if (selisih < 0) return "!text-red-600 dark:!text-red-400";
    if (selisih > 0) return "!text-blue-600 dark:!text-blue-400";
    return "!text-gray-500 dark:!text-gray-400";
};

const emptyText = () =>
    props.form.laboratorium_id === ""
        ? "Pilih laboratorium terlebih dahulu untuk menampilkan daftar barang."
        : "Tidak ada barang yang cocok dengan filter.";
</script>

<template>
    <DataTable
        :columns="columns"
        :total="items.length"
        :current-page="currentPage"
        :total-pages="totalPages"
        :per-page="perPage"
        min-width="58rem"
        :empty-text="emptyText()"
        :is-filtered="form.laboratorium_id !== ''"
        @update:current-page="currentPage = $event"
    >
        <template #filters>
            <!-- Kontrol identitas opname (sumber/lab/tanggal) sejajar dengan pencarian -->
            <slot name="identity" />

            <SearchBar
                id="search"
                :model-value="props.search"
                stretch
                placeholder="Cari nama barang..."
                @update:model-value="emit('update:search', $event)"
            />
        </template>

        <template #body>
            <tr v-for="(item, idx) in pagedItems" :key="item.barang_id">
                <td class="w-12 !text-center tabular-nums" :class="noPad">
                    {{ (currentPage - 1) * perPage + idx + 1 }}
                </td>

                <td class="w-full !whitespace-normal" :class="barangPad">
                    <span class="font-medium text-gray-800 dark:text-white/90">
                        {{ item.nama_barang }}
                    </span>
                    <span class="mt-1 flex flex-wrap items-center gap-1.5">
                        <span
                            class="rounded bg-gray-100 px-1.5 py-0.5 text-[11px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                        >
                            {{ item.kode_barang }}
                        </span>
                        <span
                            class="rounded bg-gray-100 px-1.5 py-0.5 text-[11px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                        >
                            {{ item.nama_jenis }}
                        </span>
                    </span>
                </td>

                <td class="min-w-24 tabular-nums" :class="cellPad">
                    <template v-if="!item.is_alat">-</template>
                    <template v-else>
                        {{ item.terpinjam === 0 ? 0 : `${item.terpinjam} ${item.satuan}` }}
                    </template>
                </td>

                <td class="min-w-28 tabular-nums" :class="cellPad">
                    {{ item.stok_sistem === 0 ? 0 : `${item.stok_sistem} ${item.satuan}` }}
                </td>

                <td class="min-w-32" :class="cellPad">
                    <NumberStepper
                        :id="`stok_fisik_${item.barang_id}`"
                        :name="`stok_fisik_${item.barang_id}`"
                        v-model="props.form.items[item.index].stok_fisik"
                        decrease-label="Kurangi stok fisik"
                        increase-label="Tambah stok fisik"
                    />
                </td>

                <td class="min-w-20 font-medium tabular-nums" :class="[cellPad, selisihClass(selisihOf(item))]">
                    {{ selisihOf(item) > 0 ? `+${selisihOf(item)}` : selisihOf(item) }}
                </td>

                <td class="min-w-44" :class="cellPad">
                    <input
                        v-if="selisihOf(item) !== 0"
                        v-model="props.form.items[item.index].keterangan"
                        type="text"
                        maxlength="120"
                        aria-label="Keterangan opname barang baru"
                        class="h-8 w-full min-w-0 rounded-md border-gray-200 px-2 text-[13px] text-gray-700 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200"
                    />
                    <span v-else class="text-gray-400 dark:text-gray-500" aria-label="Keterangan hanya tersedia jika ada selisih">-</span>
                </td>
            </tr>
        </template>
    </DataTable>
</template>
