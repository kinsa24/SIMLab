<script setup lang="ts">
import { computed, ref } from "vue";
import { useFilterDropdown } from "@/composables/useFilterDropdown";
import { useFixedMenuPosition } from "@/composables/useFixedMenuPosition";

interface FilterOption {
    id: number | string;
    label: string;
}

const props = defineProps<{
    modelValue: number | string;
    options: FilterOption[];
    /** Teks tombol "Semua" di dropdown; kosongkan/hapus agar tombol tidak ditampilkan. */
    placeholder?: string;
    id?: string;
    /** Lebar ikut lebar elemen pembungkus (tanpa min-w bawaan). */
    noMinWidth?: boolean;
    /** Ukuran ringkas untuk area dashboard. */
    compact?: boolean;
    /** Teks tombol kecil tanpa mengurangi tinggi tombol. */
    smallText?: boolean;
}>();

const emit = defineEmits<{
    (e: "update:modelValue", value: number | string): void;
}>();

const menuRef = ref<HTMLElement | null>(null);

const selectedLabel = computed(() => {
    if (props.modelValue === "") {
        return props.placeholder ?? "";
    }

    return props.options.find((opt) => opt.id === props.modelValue)?.label ?? props.placeholder ?? "";
});

const { dropdownOpen, dropdownRef, toggleDropdown, selectOption } = useFilterDropdown((value) => emit("update:modelValue", value), menuRef);

// Menu di-Teleport ke body + posisi fixed: tidak terpotong container ber-overflow
// (mis. kartu tabel atau modal) sehingga semua opsi selalu terlihat.
const { menuStyle, positionAfterOpen } = useFixedMenuPosition(dropdownRef, menuRef, dropdownOpen);

function toggleMenu() {
    toggleDropdown();

    if (dropdownOpen.value) {
        positionAfterOpen();
    }
}
</script>

<template>
    <div ref="dropdownRef" class="relative">
        <button
            type="button"
            :id="props.id"
            :title="selectedLabel"
            @click="toggleMenu"
            class="ui-input-field flex w-full items-center justify-between gap-2 whitespace-nowrap rounded-lg border border-gray-200 bg-white text-gray-800 hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-900 dark:text-white/90 dark:hover:bg-gray-800"
            :class="[
                compact ? 'h-8 px-2.5' : 'h-11 px-3',
                smallText || compact ? 'text-xs' : 'text-sm',
                {
                    'ui-input-compact': compact || smallText,
                    'min-w-[10rem]': !noMinWidth,
                },
            ]"
        >
            <span class="truncate">
                {{ selectedLabel }}
            </span>

            <svg
                :class="[
                    'shrink-0 text-gray-400 transition-transform duration-200',
                    compact ? 'h-3.5 w-3.5' : 'h-4 w-4',
                    {
                        'rotate-180': dropdownOpen,
                    },
                ]"
                viewBox="0 0 20 20"
                fill="none"
            >
                <path d="M6 9L12 15L18 9" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        </button>

        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-150 ease-out"
                enter-from-class="opacity-0 -translate-y-1"
                leave-active-class="transition duration-100 ease-in"
                leave-to-class="opacity-0 -translate-y-1"
            >
                <div
                    v-if="dropdownOpen"
                    ref="menuRef"
                    :style="menuStyle"
                    class="fixed z-50 w-max max-w-[min(28rem,calc(100vw-16px))] origin-top rounded-lg border border-gray-200 bg-white p-1.5 shadow-theme-lg dark:border-gray-800 dark:bg-gray-dark"
                >
                    <!-- Semua (hanya jika placeholder diisi) -->
                    <button
                        v-if="props.placeholder"
                        type="button"
                        @click="selectOption('')"
                        class="block w-full whitespace-normal break-words rounded-lg text-left leading-snug text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5"
                        :class="[
                            compact ? 'px-2.5 py-1.5 text-xs' : 'px-3 py-2 text-sm',
                            {
                                'bg-gray-100 font-medium dark:bg-white/5': modelValue === '',
                            },
                        ]"
                    >
                        {{ placeholder }}
                    </button>

                    <!-- Options -->
                    <div class="max-h-64 overflow-y-auto">
                        <button
                            v-for="opt in options"
                            :key="opt.id"
                            type="button"
                            @click="selectOption(opt.id)"
                            class="block w-full whitespace-normal break-words rounded-lg text-left leading-snug text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5"
                            :class="[
                                compact ? 'px-2.5 py-1.5 text-xs' : 'px-3 py-2 text-sm',
                                {
                                    'bg-gray-100 font-medium dark:bg-white/5': modelValue === opt.id,
                                },
                            ]"
                        >
                            {{ opt.label }}
                        </button>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>
