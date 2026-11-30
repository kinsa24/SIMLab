<script setup lang="ts">
import { Minus, Plus } from "lucide-vue-next";
import type { PeminjamanDetail } from "@/types/models";
import type { FormItemPengembalian } from "../composables/usePengembalianDetail";

defineProps<{
    item: PeminjamanDetail;
    form: FormItemPengembalian | undefined;
    disabled: boolean;
}>();

const emit = defineEmits<{
    (e: "setJumlah", value: number): void;
}>();
</script>

<template>
    <div
        class="flex flex-col gap-3 rounded-lg border border-red-100 bg-red-50 px-3 py-3 sm:flex-row sm:flex-wrap sm:items-center dark:border-red-900/40 dark:bg-red-950/30"
    >
        <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
            <label
                :for="`jumlah-kondisi-${item.id}`"
                class="text-xs font-medium text-red-800 dark:text-red-300"
            >
                Jumlah rusak
            </label>

            <div
                class="inline-flex items-center overflow-hidden rounded-lg border border-gray-300 bg-white dark:border-gray-700 dark:bg-gray-900"
            >
                <button
                    type="button"
                    aria-label="Kurangi jumlah"
                    :disabled="disabled"
                    class="flex h-9 w-9 items-center justify-center text-gray-600 transition hover:bg-gray-100 disabled:opacity-50 dark:text-gray-300 dark:hover:bg-white/10"
                    @click="emit('setJumlah', Math.max(1, (Number(form?.jumlah_kondisi) || 1) - 1))"
                >
                    <Minus class="h-4 w-4" />
                </button>

                <input
                    :id="`jumlah-kondisi-${item.id}`"
                    :value="form?.jumlah_kondisi"
                    type="number"
                    min="1"
                    :max="item.jumlah"
                    inputmode="numeric"
                    :disabled="disabled"
                    placeholder="Jumlah"
                    class="h-9 w-14 [appearance:textfield] border-x border-gray-200 bg-transparent text-center text-xs font-semibold text-gray-800 focus:outline-none dark:border-gray-700 dark:text-white/90 [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
                    @input="emit('setJumlah', ($event.target as HTMLInputElement).valueAsNumber)"
                />

                <button
                    type="button"
                    aria-label="Tambah jumlah"
                    :disabled="disabled"
                    class="flex h-9 w-9 items-center justify-center text-gray-600 transition hover:bg-gray-100 disabled:opacity-50 dark:text-gray-300 dark:hover:bg-white/10"
                    @click="emit('setJumlah', Math.min(item.jumlah, (Number(form?.jumlah_kondisi) || 0) + 1))"
                >
                    <Plus class="h-4 w-4" />
                </button>
            </div>

            <span class="text-xs text-gray-600 dark:text-gray-400">
                dari {{ item.jumlah }} {{ item.barang?.satuan?.nama_satuan }}. Sisanya otomatis dihitung baik.
            </span>
        </div>
    </div>
</template>
