<script setup lang="ts">
withDefaults(
    defineProps<{
        modelValue: boolean;
        disabled?: boolean;
    }>(),
    {
        disabled: false,
    },
);

defineEmits<{
    (e: "update:modelValue", value: boolean): void;
}>();
</script>

<template>
    <button
        type="button"
        role="switch"
        :aria-checked="modelValue"
        :disabled="disabled"
        @click="$emit('update:modelValue', !modelValue)"
        :class="[
            'relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-[#059669]/50 focus:ring-offset-2',
            modelValue
                ? 'bg-[#059669]'
                : 'bg-gray-300 dark:bg-gray-600',
            disabled ? 'cursor-not-allowed opacity-50' : 'cursor-pointer',
        ]"
    >
        <span
            :class="[
                'inline-block h-5 w-5 transform rounded-full bg-white shadow transition-transform duration-200',
                modelValue ? 'translate-x-5' : 'translate-x-0.5',
            ]"
        />
    </button>
</template>
