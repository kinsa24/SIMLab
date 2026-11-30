<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, nextTick } from "vue";

const props = defineProps<{
    from: string;
    to: string;
}>();

const emit = defineEmits<{
    (e: "update:from", value: string): void;
    (e: "update:to", value: string): void;
}>();

const dropdownOpen = ref(false);
const dropdownRef = ref<HTMLElement | null>(null);
const buttonRef = ref<HTMLElement | null>(null);
const panelStyle = ref<Record<string, string>>({});

const PANEL_WIDTH = 320;
const MARGIN = 16;

const toDateInput = (date: Date) => date.toISOString().slice(0, 10);

const formatShort = (dateStr: string) =>
    new Date(dateStr).toLocaleDateString("id-ID", {
        day: "2-digit",
        month: "short",
    });

const label = computed(() => {
    if (!props.from && !props.to) return "Tanggal";
    if (props.from && props.to) return `${formatShort(props.from)} - ${formatShort(props.to)}`;
    if (props.from) return `Sejak ${formatShort(props.from)}`;
    return `Sampai ${formatShort(props.to)}`;
});

const setRange = (from: string, to: string) => {
    emit("update:from", from);
    emit("update:to", to);
};

const applyPreset = (preset: "hari-ini" | "7-hari" | "bulan-ini" | "semua") => {
    const today = new Date();

    if (preset === "semua") {
        setRange("", "");
    } else if (preset === "hari-ini") {
        const iso = toDateInput(today);
        setRange(iso, iso);
    } else if (preset === "7-hari") {
        const start = new Date(today);
        start.setDate(start.getDate() - 6);
        setRange(toDateInput(start), toDateInput(today));
    } else if (preset === "bulan-ini") {
        const start = new Date(today.getFullYear(), today.getMonth(), 1);
        setRange(toDateInput(start), toDateInput(today));
    }

    dropdownOpen.value = false;
};

const updatePanelPosition = () => {
    if (!buttonRef.value) return;

    const rect = buttonRef.value.getBoundingClientRect();
    const viewportWidth = window.innerWidth;

    // Lebar panel: pas 320px kalau layar cukup, atau menyesuaikan layar sempit
    const width = Math.min(PANEL_WIDTH, viewportWidth - MARGIN * 2);

    // Posisi ideal: sejajar kiri tombol, tapi dipaksa tetap di dalam layar
    let left = rect.left;
    if (left + width > viewportWidth - MARGIN) {
        left = viewportWidth - MARGIN - width;
    }
    if (left < MARGIN) {
        left = MARGIN;
    }

    panelStyle.value = {
        position: "fixed",
        top: `${rect.bottom + 8}px`,
        left: `${left}px`,
        width: `${width}px`,
    };
};

const toggleDropdown = async () => {
    dropdownOpen.value = !dropdownOpen.value;
    if (dropdownOpen.value) {
        await nextTick();
        updatePanelPosition();
    }
};

const handleClickOutside = (event: MouseEvent) => {
    if (dropdownRef.value && !dropdownRef.value.contains(event.target as Node)) {
        dropdownOpen.value = false;
    }
};

const handleReposition = () => {
    if (dropdownOpen.value) updatePanelPosition();
};

onMounted(() => {
    document.addEventListener("click", handleClickOutside);
    window.addEventListener("resize", handleReposition);
    window.addEventListener("scroll", handleReposition, true);
});

onUnmounted(() => {
    document.removeEventListener("click", handleClickOutside);
    window.removeEventListener("resize", handleReposition);
    window.removeEventListener("scroll", handleReposition, true);
});
</script>

<template>
    <div ref="dropdownRef" class="relative w-full sm:w-auto">
        <button
            ref="buttonRef"
            type="button"
            @click="toggleDropdown"
            class="ui-input-field flex h-11 w-full min-w-0 items-center gap-2 whitespace-nowrap rounded-lg border border-gray-200 bg-white px-3 text-sm text-gray-800 hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-900 dark:text-white/90 dark:hover:bg-gray-800"
        >
            <svg class="h-4 w-4 shrink-0 text-gray-400" viewBox="0 0 20 20" fill="none">
                <path
                    d="M6 2v3M14 2v3M3 8h14M4 4h12a1 1 0 011 1v11a1 1 0 01-1 1H4a1 1 0 01-1-1V5a1 1 0 011-1z"
                    stroke="currentColor"
                    stroke-width="1.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                />
            </svg>

            <span class="min-w-0 truncate">{{ label }}</span>

            <svg
                :class="['h-4 w-4 shrink-0 text-gray-400 transition-transform duration-200', { 'rotate-180': dropdownOpen }]"
                viewBox="0 0 20 20"
                fill="none"
            >
                <path d="M6 9L12 15L18 9" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        </button>

        <div
            v-if="dropdownOpen"
            :style="panelStyle"
            class="z-50 rounded-lg border border-gray-200 bg-white p-3 shadow-theme-lg dark:border-gray-800 dark:bg-gray-dark"
        >
            <!-- Preset cepat -->
            <div class="grid grid-cols-2 gap-1.5">
                <button
                    type="button"
                    @click="applyPreset('hari-ini')"
                    class="rounded-lg px-3 py-2 text-left text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5"
                >
                    Hari Ini
                </button>
                <button
                    type="button"
                    @click="applyPreset('7-hari')"
                    class="rounded-lg px-3 py-2 text-left text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5"
                >
                    7 Hari Terakhir
                </button>
                <button
                    type="button"
                    @click="applyPreset('bulan-ini')"
                    class="rounded-lg px-3 py-2 text-left text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5"
                >
                    Bulan Ini
                </button>
                <button
                    type="button"
                    @click="applyPreset('semua')"
                    class="rounded-lg px-3 py-2 text-left text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5"
                >
                    Semua
                </button>
            </div>

            <div class="my-3 border-t border-gray-200 dark:border-gray-800" />

            <!-- Custom range -->
            <p class="mb-2 text-xs font-medium text-gray-400">Rentang khusus</p>
            <div class="flex items-center gap-2">
                <input
                    id="date-from"
                    name="date-from"
                    :value="from"
                    @input="emit('update:from', ($event.target as HTMLInputElement).value)"
                    type="date"
                    class="h-9 w-full min-w-0 rounded-lg border border-gray-200 bg-white px-2 text-sm text-gray-800 focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-800 dark:bg-gray-900 dark:text-white/90"
                />
                <span class="shrink-0 text-xs text-gray-400">s/d</span>
                <input
                    id="date-to"
                    name="date-to"
                    :value="to"
                    @input="emit('update:to', ($event.target as HTMLInputElement).value)"
                    type="date"
                    class="h-9 w-full min-w-0 rounded-lg border border-gray-200 bg-white px-2 text-sm text-gray-800 focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-800 dark:bg-gray-900 dark:text-white/90"
                />
            </div>
        </div>
    </div>
</template>
