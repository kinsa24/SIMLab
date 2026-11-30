<script setup lang="ts">
import type { FeedbackTab } from "../composables/useFeedback";

defineProps<{
    modelValue: FeedbackTab;
}>();

const emit = defineEmits<{
    (e: "update:modelValue", value: FeedbackTab): void;
}>();

const inactiveClass =
    "border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300";
const activeClass = "border-[#059669] text-[#059669]";
</script>

<template>
    <!-- Tabs -->
    <div class="flex gap-1 border-b border-gray-200 dark:border-gray-800">
        <button
            type="button"
            @click="emit('update:modelValue', 'feedback')"
            :class="['border-b-2 px-4 py-2.5 text-sm font-medium transition', modelValue === 'feedback' ? activeClass : inactiveClass]"
        >
            Feedback
        </button>
        <button
            type="button"
            @click="emit('update:modelValue', 'kategori')"
            :class="['border-b-2 px-4 py-2.5 text-sm font-medium transition', modelValue === 'kategori' ? activeClass : inactiveClass]"
        >
            Kategori
        </button>
    </div>
</template>
