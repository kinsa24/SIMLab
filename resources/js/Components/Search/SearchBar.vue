<script setup lang="ts">
const props = defineProps<{
    modelValue: string;
    placeholder?: string;
    stretch?: boolean;
}>();

defineEmits<{
    (e: "update:modelValue", value: string): void;
}>();
</script>

<template>
    <form @submit.prevent class="min-w-0 flex-1">
        <div
            :class="[
                'shadow-theme-xs flex h-11 w-full overflow-hidden rounded-lg border border-gray-200 bg-white focus-within:border-brand-300 focus-within:ring-3 focus-within:ring-brand-500/10 dark:border-gray-800 dark:bg-white/[0.03] dark:focus-within:border-brand-800',
                { 'xl:w-[430px]': !props.stretch },
            ]"
        >
            <!-- Input -->
            <input
                id="search"
                name="search"
                :value="modelValue"
                @input="$emit('update:modelValue', ($event.target as HTMLInputElement).value)"
                type="text"
                :placeholder="placeholder ?? 'Search...'"
                class="h-full min-w-0 flex-1 border-0 bg-transparent px-4 text-sm text-gray-800 placeholder:text-gray-400 focus:outline-hidden focus:ring-0 dark:text-white/90 dark:placeholder:text-white/30"
            />

            <!-- Search Icon -->
            <span
                class="flex w-12 shrink-0 items-center justify-center border-l border-gray-200 bg-gray-100 dark:border-gray-800 dark:bg-white/[0.05]"
            >
                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="currentColor"
                    class="h-4 w-4 text-gray-500 dark:text-gray-400"
                >
                    <path
                        fill-rule="evenodd"
                        clip-rule="evenodd"
                        d="M10.5 3.75a6.75 6.75 0 1 0 0 13.5 6.75 6.75 0 0 0 0-13.5ZM2.25 10.5a8.25 8.25 0 1 1 14.59 5.28l4.69 4.69a.75.75 0 1 1-1.06 1.06l-4.69-4.69A8.25 8.25 0 0 1 2.25 10.5Z"
                    />
                </svg>
            </span>
        </div>
    </form>
</template>
