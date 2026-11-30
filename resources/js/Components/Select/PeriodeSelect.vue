<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from "vue";
import { generatePeriodeOptions } from "@/composables/usePeriodeOptions";

const props = defineProps<{
    modelValue: string;
    id?: string;
}>();

const emit = defineEmits<{
    (e: "update:modelValue", value: string): void;
}>();

const options = generatePeriodeOptions(2);

const isManualMode = ref(false);
const manualValue = ref("");

const dropdownOpen = ref(false);
const dropdownRef = ref<HTMLElement | null>(null);

const selectedLabel = computed(() => {
    if (isManualMode.value) {
        return props.modelValue || "Isi periode manual...";
    }

    if (!props.modelValue) {
        return "Pilih periode";
    }

    return props.modelValue;
});

const toggleDropdown = () => {
    dropdownOpen.value = !dropdownOpen.value;
};

const selectOption = (value: string) => {
    isManualMode.value = false;
    manualValue.value = "";

    emit("update:modelValue", value);

    dropdownOpen.value = false;
};

const selectManual = () => {
    isManualMode.value = true;
    manualValue.value = "";

    emit("update:modelValue", "");

    dropdownOpen.value = false;
};

const onManualInput = (event: Event) => {
    const value = (event.target as HTMLInputElement).value;

    manualValue.value = value;
    emit("update:modelValue", value);
};

const handleClickOutside = (event: MouseEvent) => {
    if (
        dropdownRef.value &&
        !dropdownRef.value.contains(event.target as Node)
    ) {
        dropdownOpen.value = false;
    }
};

onMounted(() => {
    document.addEventListener("click", handleClickOutside);
});

onUnmounted(() => {
    document.removeEventListener("click", handleClickOutside);
});
</script>

<template>
    <div ref="dropdownRef" class="relative">
        <button
            :id="id"
            type="button"
            @click="toggleDropdown"
            :aria-expanded="dropdownOpen"
            :aria-haspopup="true"
            class="ui-input-field flex h-11 w-full items-center justify-between gap-2 rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:hover:bg-gray-800"
        >
            <span class="truncate">
                {{ selectedLabel }}
            </span>

            <svg
                :class="[
                    'h-4 w-4 shrink-0 text-gray-400 transition-transform duration-200',
                    { 'rotate-180': dropdownOpen },
                ]"
                viewBox="0 0 20 20"
                fill="none"
                aria-hidden="true"
            >
                <path
                    d="M6 9L12 15L18 9"
                    stroke="currentColor"
                    stroke-width="1.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                />
            </svg>
        </button>

        <div
            v-if="dropdownOpen"
            class="absolute left-0 z-20 mt-2 max-h-72 w-full min-w-[14rem] overflow-y-auto rounded-lg border border-gray-200 bg-white p-1.5 shadow-theme-lg dark:border-gray-800 dark:bg-gray-dark"
        >
            <button
                v-for="opt in options"
                :key="opt.id"
                type="button"
                @click="selectOption(opt.id)"
                class="block w-full whitespace-nowrap rounded-lg px-3 py-2 text-left text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5"
                :class="{
                    'bg-gray-100 font-medium dark:bg-white/5':
                        !isManualMode && modelValue === opt.id,
                }"
            >
                {{ opt.label }}
            </button>

            <div
                class="my-1.5 border-t border-gray-200 dark:border-gray-800"
            />

            <button
                type="button"
                @click="selectManual"
                class="block w-full whitespace-nowrap rounded-lg px-3 py-2 text-left text-sm text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-white/5"
                :class="{
                    'bg-gray-100 font-medium dark:bg-white/5':
                        isManualMode,
                }"
            >
                Lainnya (isi manual)
            </button>

            <div v-if="isManualMode" class="mt-1.5 px-1">
                <input
                    id="periode_manual"
                    name="periode_manual"
                    :value="manualValue"
                    @input="onManualInput"
                    type="text"
                    placeholder="Contoh: Ganjil 2018/2019"
                    autocomplete="off"
                    class="h-9 w-full rounded-lg border border-gray-200 bg-white px-2 text-sm text-gray-800 focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-800 dark:bg-gray-900 dark:text-white/90"
                />
            </div>
        </div>
    </div>
</template>
