<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from "vue";

interface BarangOption {
    id: number;
    kode_barang: string;
    nama_barang: string;
}

const props = defineProps<{
    modelValue: number | "";
    barangs: BarangOption[];
    invalid?: boolean;
}>();

const emit = defineEmits<{
    (e: "update:modelValue", value: number | ""): void;
}>();

const query = ref("");
const isOpen = ref(false);
const wrapperRef = ref<HTMLElement | null>(null);
const triggerRef = ref<HTMLButtonElement | null>(null);
const dropdownRef = ref<HTMLElement | null>(null);
const dropdownStyle = ref<{ top?: string; bottom?: string; left: string; width: string }>({ left: "0px", width: "0px" });

const selected = computed(() =>
    props.barangs.find((b) => b.id === props.modelValue) ?? null,
);

const filtered = computed(() => {
    const keyword = query.value.trim().toLowerCase();
    if (!keyword) return props.barangs.slice(0, 20);

    return props.barangs
        .filter(
            (b) =>
                b.nama_barang.toLowerCase().includes(keyword) ||
                b.kode_barang.toLowerCase().includes(keyword),
        )
        .slice(0, 20);
});

// Posisi absolute relatif dokumen (scroll ditambahkan) — dropdown di-teleport
// ke body supaya tidak terpotong container overflow-x tabel (mobile).
// Selalu membuka ke bawah; ruang kurang diatasi scroll halaman.
const positionDropdown = () => {
    const trigger = triggerRef.value;
    if (!trigger) return;

    const rect = trigger.getBoundingClientRect();
    const gap = 4;

    dropdownStyle.value = {
        left: `${Math.max(8, rect.left + window.scrollX)}px`,
        width: `${rect.width}px`,
        top: `${rect.bottom + window.scrollY + gap}px`,
    };
};

const openDropdown = () => {
    query.value = "";
    positionDropdown();
    isOpen.value = true;
    window.addEventListener("resize", positionDropdown);
    // Scroll (termasuk scroll container tabel) → tutup dropdown agar posisi
    // tidak meleset; scroll di dalam daftar dropdown sendiri diabaikan.
    window.addEventListener("scroll", onScrollWhileOpen, true);
};

const closeDropdown = () => {
    isOpen.value = false;
    window.removeEventListener("resize", positionDropdown);
    window.removeEventListener("scroll", onScrollWhileOpen, true);
};

const onScrollWhileOpen = (event: Event) => {
    const target = event.target as Node | null;
    if (dropdownRef.value && target && dropdownRef.value.contains(target)) {
        return;
    }
    closeDropdown();
};

const toggleDropdown = () => {
    if (isOpen.value) {
        closeDropdown();
        return;
    }
    openDropdown();
};

const pick = (barang: BarangOption) => {
    emit("update:modelValue", barang.id);
    closeDropdown();
};

const handleClickOutside = (event: MouseEvent) => {
    const target = event.target as Node;
    if (wrapperRef.value?.contains(target)) return;
    if (dropdownRef.value?.contains(target)) return;
    closeDropdown();
};

onMounted(() => document.addEventListener("click", handleClickOutside));
onUnmounted(() => {
    document.removeEventListener("click", handleClickOutside);
    window.removeEventListener("resize", positionDropdown);
    window.removeEventListener("scroll", onScrollWhileOpen, true);
});
</script>

<template>
    <div ref="wrapperRef" class="relative">
        <button
            ref="triggerRef"
            type="button"
            @click="toggleDropdown"
            :aria-expanded="isOpen"
            aria-haspopup="listbox"
            :class="[
                'ui-input-field flex h-[38px] w-full items-center justify-between gap-2 rounded-lg border bg-white px-3 text-left text-xs shadow-sm focus:outline-none dark:bg-gray-900',
                invalid
                    ? 'border-red-300 dark:border-red-500/50'
                    : 'border-gray-300 dark:border-gray-700',
            ]"
        >
            <span
                v-if="selected"
                class="truncate text-gray-800 dark:text-white/90"
            >
                {{ selected.kode_barang }} - {{ selected.nama_barang }}
            </span>
            <span v-else class="text-gray-400 dark:text-gray-500">
                Pilih barang
            </span>

            <svg
                :class="[
                    'h-4 w-4 shrink-0 text-gray-400 transition-transform duration-200',
                    { 'rotate-180': isOpen },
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

        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-150 ease-out"
                enter-from-class="opacity-0 -translate-y-1 scale-95"
                enter-to-class="opacity-100 translate-y-0 scale-100"
                leave-active-class="transition duration-100 ease-in"
                leave-from-class="opacity-100 translate-y-0 scale-100"
                leave-to-class="opacity-0 -translate-y-1 scale-95"
            >
                <div
                    v-if="isOpen"
                    ref="dropdownRef"
                    :style="dropdownStyle"
                    class="absolute z-40 origin-top rounded-lg border border-gray-200 bg-white p-2 shadow-lg dark:border-gray-700 dark:bg-gray-800"
                >
                    <input
                        v-model="query"
                        type="text"
                        name="barang-search"
                        autofocus
                        placeholder="Cari kode atau nama..."
                        class="mb-2 block w-full rounded-md border border-gray-200 px-2.5 py-1.5 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                    />

                    <ul class="max-h-40 overflow-y-auto custom-scrollbar">
                        <li
                            v-for="b in filtered"
                            :key="b.id"
                            @click="pick(b)"
                            class="cursor-pointer rounded-md px-2.5 py-1.5 text-xs text-gray-700 hover:bg-indigo-50 dark:text-gray-300 dark:hover:bg-indigo-500/10"
                        >
                            <span class="font-medium">{{ b.kode_barang }}</span> - {{ b.nama_barang }}
                        </li>

                        <li
                            v-if="filtered.length === 0"
                            class="px-2.5 py-2 text-xs text-gray-400"
                        >
                            Tidak ada barang cocok.
                        </li>
                    </ul>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>
