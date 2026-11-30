<script setup lang="ts">
import FilterDropdown from "@/Components/Select/FilterDropdown.vue";
import InputError from "@/Components/Input/InputError.vue";
import type { useStokOpnameCreate } from "../composables/useStokOpnameCreate";

interface Option {
    id: number;
    label: string;
}

defineProps<{
    form: ReturnType<typeof useStokOpnameCreate>["form"];
    sumberOptions: Option[];
    sumberIndex: number | "";
    sumberLabel: string;
    kegiatanLocked: boolean;
    labOptions: Option[];
    tanggalOpname: string;
    tanggalError?: string;
}>();

const emit = defineEmits<{
    (e: "update:sumber", value: number | string): void;
    (e: "update:laboratorium", value: number | string): void;
    (e: "update:tanggalOpname", value: string): void;
}>();
</script>

<template>
    <!-- Sumber pengadaan (terkunci saat opname dibuat dari identitas kegiatan) -->
    <div class="w-full sm:w-56">
        <div
            v-if="kegiatanLocked"
            class="flex h-11 w-full items-center rounded-lg border border-gray-200 bg-gray-50 px-3 text-sm text-gray-600 dark:border-gray-800 dark:bg-gray-800/50 dark:text-gray-300"
            :title="sumberLabel"
        >
            <span class="truncate">{{ sumberLabel }}</span>
        </div>

        <FilterDropdown
            v-else
            id="sumber"
            :model-value="sumberIndex"
            :options="sumberOptions"
            placeholder="Pilih Sumber Pengadaan"
            no-min-width
            @update:model-value="emit('update:sumber', $event)"
        />

        <InputError :message="form.errors.sumber" />
    </div>

    <!-- Laboratorium -->
    <div class="w-full sm:w-48">
        <FilterDropdown
            id="laboratorium"
            :model-value="form.laboratorium_id"
            :options="labOptions"
            placeholder="Pilih Laboratorium"
            no-min-width
            @update:model-value="emit('update:laboratorium', $event)"
        />

        <InputError :message="form.errors.laboratorium_id" />
    </div>

    <!-- Tanggal opname -->
    <div class="w-full sm:w-48">
        <input
            id="tanggal_opname"
            name="tanggal_opname"
            :value="tanggalOpname"
            type="datetime-local"
            aria-label="Tanggal dan jam opname laboratorium"
            class="block h-11 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 shadow-sm focus:border-indigo-300 focus:outline-none focus:ring-3 focus:ring-indigo-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
            @input="emit('update:tanggalOpname', ($event.target as HTMLInputElement).value)"
        />

        <InputError :message="tanggalError" />
    </div>
</template>
