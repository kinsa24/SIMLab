<script setup lang="ts">
import { Minus, Plus, Trash2 } from "lucide-vue-next";

const props = withDefaults(
    defineProps<{
        modelValue: number | string;
        id?: string;
        name?: string;
        min?: number;
        max?: number;
        width?: number; // lebar kotak dalam px
        decreaseLabel?: string;
        increaseLabel?: string;
        disabled?: boolean;
        /** Saat nilai menyentuh `min`, tombol "−" berubah jadi ikon sampah. */
        removeAtMin?: boolean;
        removeLabel?: string;
    }>(),
    {
        min: 0,
        width: 80,
        decreaseLabel: "Kurangi",
        increaseLabel: "Tambah",
        disabled: false,
        removeAtMin: false,
        removeLabel: "Hapus",
    },
);

const emit = defineEmits<{
    (e: "update:modelValue", value: number | string): void;
    (e: "remove"): void;
}>();

const current = () => {
    const nilai = Number(props.modelValue);
    return Number.isNaN(nilai) ? 0 : nilai;
};

const clamp = (nilai: number) => {
    const atas = props.max === undefined ? nilai : Math.min(props.max, nilai);
    return Math.max(props.min, atas);
};

const step = (delta: number) => emit("update:modelValue", clamp(current() + delta));

// Input dikosongkan -> kirim "" (sama seperti v-model.number), selain itu kirim angka
const onInput = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const raw = input.value;

    if (raw === "") {
        emit("update:modelValue", "");
        return;
    }

    const nilai = Number(raw);

    // Mode "hapus di nilai minimum": nilai tidak boleh turun di bawah batas
    // (mis. ketik 0 saat jumlah minimal 1). Langsung dipulihkan ke `min`.
    if (props.removeAtMin && (Number.isNaN(nilai) || nilai < props.min)) {
        input.value = String(props.min);
        emit("update:modelValue", props.min);
        return;
    }

    emit("update:modelValue", nilai);
};

// Saat fokus lepas, kosong / nilai di luar batas dirapikan ke nilai yang sah.
const onBlur = (event: FocusEvent) => {
    if (!props.removeAtMin) return;

    const input = event.target as HTMLInputElement;
    const nilai = clamp(current());

    if (input.value !== String(nilai)) {
        input.value = String(nilai);
    }

    if (Number(props.modelValue) !== nilai) {
        emit("update:modelValue", nilai);
    }
};

const canDecrease = () => current() > props.min;
const canIncrease = () => props.max === undefined || current() < props.max;

// Tombol kiri menjadi aksi hapus saat nilai sudah di batas bawah.
const showRemove = () => props.removeAtMin && current() <= props.min;
</script>

<template>
    <div
        :style="{ width: `${width}px` }"
        :class="[
            'flex h-9 items-center overflow-hidden rounded-lg border border-gray-300 bg-white shadow-sm focus-within:border-indigo-300 focus-within:ring-3 focus-within:ring-indigo-500/10 dark:border-gray-700 dark:bg-gray-900',
            disabled ? 'cursor-not-allowed border-gray-200 bg-gray-50 opacity-60 dark:border-gray-800 dark:bg-white/[0.02]' : '',
        ]"
    >
        <button
            v-if="showRemove()"
            type="button"
            :aria-label="removeLabel"
            :title="removeLabel"
            :disabled="disabled"
            @click="emit('remove')"
            class="flex h-full w-6 shrink-0 items-center justify-center text-red-600 transition-colors hover:bg-red-50 hover:text-red-700 disabled:cursor-not-allowed disabled:opacity-40 dark:text-red-400 dark:hover:bg-red-500/10 dark:hover:text-red-300"
        >
            <Trash2 class="h-4 w-4" />
        </button>

        <button
            v-else
            type="button"
            :aria-label="decreaseLabel"
            :disabled="disabled || !canDecrease()"
            @click="step(-1)"
            class="flex h-full w-6 shrink-0 items-center justify-center text-gray-500 hover:bg-gray-100 hover:text-gray-800 disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-transparent dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white/90"
        >
            <Minus class="h-4 w-4" />
        </button>

        <input
            :id="id"
            :name="name"
            type="number"
            :min="min"
            :max="max"
            :value="modelValue"
            :disabled="disabled"
            @input="onInput"
            @blur="onBlur"
            style="width: 0"
            class="h-full min-w-0 flex-1 border-0 bg-transparent p-0 text-center text-[13px] text-gray-800 focus:outline-none focus:ring-0 disabled:cursor-not-allowed disabled:text-gray-400 dark:text-white/90 dark:disabled:text-gray-500 [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
        />

        <button
            type="button"
            :aria-label="increaseLabel"
            :disabled="disabled || !canIncrease()"
            @click="step(1)"
            class="flex h-full w-6 shrink-0 items-center justify-center text-gray-500 hover:bg-gray-100 hover:text-gray-800 disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-transparent dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white/90"
        >
            <Plus class="h-4 w-4" />
        </button>
    </div>
</template>
