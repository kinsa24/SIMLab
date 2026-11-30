<script setup lang="ts">
import type { FaqTab } from "../composables/useFaq";

defineProps<{
    modelValue: FaqTab;
}>();

const emit = defineEmits<{
    (e: "update:modelValue", value: FaqTab): void;
}>();
</script>

<template>
    <!-- Tabs -->
    <div class="flex gap-1 border-b border-gray-200 dark:border-gray-800">
        <button
            type="button"
            @click="emit('update:modelValue', 'faq')"
            :class="[
                'border-b-2 px-4 py-2.5 text-sm font-medium transition',
                modelValue === 'faq'
                    ? 'border-[#059669] text-[#059669]'
                    : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300',
            ]"
        >
            FAQ
        </button>
        <button
            type="button"
            @click="emit('update:modelValue', 'kategori')"
            :class="[
                'border-b-2 px-4 py-2.5 text-sm font-medium transition',
                modelValue === 'kategori'
                    ? 'border-[#059669] text-[#059669]'
                    : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300',
            ]"
        >
            Kategori
        </button>
        <button
            type="button"
            @click="emit('update:modelValue', 'kontak')"
            :class="[
                'border-b-2 px-4 py-2.5 text-sm font-medium transition',
                modelValue === 'kontak'
                    ? 'border-[#059669] text-[#059669]'
                    : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300',
            ]"
        >
            Kontak
        </button>
    </div>
</template>
