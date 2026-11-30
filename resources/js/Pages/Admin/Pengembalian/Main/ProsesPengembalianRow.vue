<script setup lang="ts">
import FilterDropdown from "@/Components/Select/FilterDropdown.vue";
import JumlahStepper from "./JumlahStepper.vue";
import type { PeminjamanDetail } from "@/types/models";
import type { FormItemPengembalian, KondisiKembali } from "../composables/usePengembalianDetail";

defineProps<{
    item: PeminjamanDetail;
    index: number;
    form: FormItemPengembalian | undefined;
    disabled: boolean;
}>();

const emit = defineEmits<{
    (e: "setKondisi", value: KondisiKembali): void;
    (e: "setJumlah", value: number): void;
}>();

const kondisiOptions: { id: KondisiKembali; label: string }[] = [
    { id: "baik", label: "Baik" },
    { id: "rusak", label: "Rusak" },
];

function onKondisi(value: number | string) {
    emit("setKondisi", String(value) as KondisiKembali);
}
</script>

<template>
    <tr>
        <td class="!text-center align-top">
            {{ index + 1 }}
        </td>

        <td class="!text-gray-800 align-top dark:!text-white/90">
            {{ item.barang?.nama_barang ?? "-" }}
            <span class="mt-0.5 flex flex-wrap items-center gap-1.5">
                <span class="rounded bg-gray-100 px-1.5 py-0.5 text-[11px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                    {{ item.barang?.kode_barang }}
                </span>
                <span class="rounded bg-gray-100 px-1.5 py-0.5 text-[11px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                    {{ item.barang?.jenis?.nama_jenis }}
                </span>
            </span>
        </td>

        <td class="!text-center align-middle">
            {{ item.jumlah }}
            {{ item.barang?.satuan?.nama_satuan }}
        </td>

        <td class="align-top">
            <FilterDropdown
                :model-value="form?.kondisi ?? 'baik'"
                :options="kondisiOptions"
                no-min-width
                class="w-32"
                @update:model-value="onKondisi"
            />
        </td>
    </tr>

    <!-- Panel jumlah (muncul saat Rusak/Hilang dan volume > 1; volume 1 jumlahnya pasti 1) -->
    <tr v-if="(form?.kondisi ?? 'baik') !== 'baik' && item.jumlah > 1">
        <td colspan="4" class="!border-b !px-3 !pt-0 !pb-3">
            <JumlahStepper :item="item" :form="form" :disabled="disabled" @set-jumlah="emit('setJumlah', $event)" />
        </td>
    </tr>
</template>
