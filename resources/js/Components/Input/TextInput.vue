<script setup lang="ts">
import { onMounted, ref } from "vue";

defineOptions({
    inheritAttrs: false,
});

const props = defineProps<{
    modelValue?: string | number;
    type?: string;
}>();

defineEmits<{
    (e: "update:modelValue", value: string): void;
}>();

const input = ref<HTMLInputElement | null>(null);

onMounted(() => {
    if (input.value?.hasAttribute("autofocus")) {
        input.value.focus();
    }
});

defineExpose({
    focus: () => input.value?.focus(),
});
</script>

<template>
    <input
        ref="input"
        :type="type ?? 'text'"
        :value="modelValue"
        v-bind="$attrs"
        @input="
            $emit(
                'update:modelValue',
                ($event.target as HTMLInputElement).value,
            )
        "
        class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
    />
</template>
