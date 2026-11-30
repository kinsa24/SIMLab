<script setup lang="ts">
defineProps<{
    modelValue: "pengadaan" | "bekas";
}>();

const emit = defineEmits<{
    (e: "update:modelValue", value: "pengadaan" | "bekas"): void;
}>();

const tabs = [
    { value: "pengadaan" as const, label: "Barang Baru" },
    { value: "bekas" as const, label: "Barang Sisa" },
];
</script>

<template>
    <div
        role="tablist"
        aria-label="Jenis barang pada stok opname"
        class="flex gap-1 border-b border-gray-200 dark:border-gray-800"
    >
        <button
            v-for="tab in tabs"
            :key="tab.value"
            type="button"
            role="tab"
            :aria-selected="modelValue === tab.value"
            :class="[
                'flex items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-medium transition',
                modelValue === tab.value
                    ? 'border-brand-500 text-brand-600 dark:border-brand-400 dark:text-brand-400'
                    : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300',
            ]"
            @click="emit('update:modelValue', tab.value)"
        >
            {{ tab.label }}
        </button>
    </div>
</template>
