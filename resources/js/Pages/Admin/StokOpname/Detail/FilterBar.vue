<script setup lang="ts">
import { computed } from "vue";
import SearchBar from "@/Components/Search/SearchBar.vue";
import InputError from "@/Components/Input/InputError.vue";
import FilterDropdown from "@/Components/Select/FilterDropdown.vue";
import ActiveFilters, { type FilterChip } from "@/Components/Search/ActiveFilters.vue";
import type { FilterGroup } from "@/types/models";

const props = defineProps<{
    search: string;
    filters: Record<string, number[]>;
    filterGroups: FilterGroup[];
    activeFilters: FilterChip[];
    hanyaSelisih: boolean;
    isEditable: boolean;
    tanggalOpname: string;
    tanggalError?: string;
    showing: number;
    total: number;
}>();

const emit = defineEmits<{
    (e: "update:search", value: string): void;
    (e: "update:filters", value: Record<string, number[]>): void;
    (e: "update:hanyaSelisih", value: boolean): void;
    (e: "update:tanggalOpname", value: string): void;
    (e: "removeFilter", key: string): void;
    (e: "clearAllFilters"): void;
}>();

const jenisGroup = computed(() => props.filterGroups.find((group) => group.key === "jenis"));
const jenisValue = computed(() => props.filters.jenis?.[0] ?? "");

function updateJenis(value: number | string) {
    emit("update:filters", {
        ...props.filters,
        jenis: value === "" ? [] : [Number(value)],
    });
}

const controlClass =
    "block h-11 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 shadow-sm focus:border-indigo-300 focus:outline-none focus:ring-3 focus:ring-indigo-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90";
</script>

<template>
    <div class="flex w-full flex-col gap-3 sm:flex-row sm:items-center">
        <SearchBar
            :model-value="search"
            stretch
            placeholder="Cari nama barang..."
            @update:model-value="emit('update:search', $event)"
        />

        <!-- Draft: tanggal sejajar dengan pencarian -->
        <div v-if="isEditable" class="w-full sm:w-44 sm:shrink-0">
            <input
                id="tanggal_opname"
                :value="tanggalOpname"
                type="datetime-local"
                aria-label="Tanggal opname"
                :class="controlClass"
                @input="emit('update:tanggalOpname', ($event.target as HTMLInputElement).value)"
            />
            <InputError :message="tanggalError" />
        </div>

        <!-- Selesai: hanya dropdown jenis + centang selisih -->
        <template v-else>
            <div class="w-full sm:w-44 sm:shrink-0">
                <FilterDropdown
                    id="filter_jenis"
                    :model-value="jenisValue"
                    :options="jenisGroup?.options ?? []"
                    placeholder="Semua Jenis"
                    no-min-width
                    @update:model-value="updateJenis"
                />
            </div>

            <label
                class="flex h-11 shrink-0 cursor-pointer items-center gap-2 text-sm text-gray-700 dark:text-gray-300"
            >
                <input
                    :checked="hanyaSelisih"
                    type="checkbox"
                    class="size-4 shrink-0 rounded border-gray-300 text-[#059669] focus:ring-[#059669]/40 dark:border-gray-600 dark:bg-gray-800"
                    @change="emit('update:hanyaSelisih', ($event.target as HTMLInputElement).checked)"
                />
                <span class="whitespace-nowrap">Selisih ≠ 0</span>
            </label>
        </template>
    </div>

    <div class="w-full space-y-2">
        <ActiveFilters
            v-if="activeFilters.length"
            :filters="activeFilters"
            @remove="emit('removeFilter', $event)"
            @clear-all="emit('clearAllFilters')"
        />
        <p class="text-xs text-gray-500 dark:text-gray-400">Menampilkan {{ showing }} dari {{ total }} barang</p>
    </div>
</template>
