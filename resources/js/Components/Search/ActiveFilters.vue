<template>
  <div v-if="filters.length" class="flex flex-wrap items-center gap-2">
    <span
      v-for="(filter, index) in filters"
      :key="filter.key"
      class="inline-flex items-center gap-1.5 bg-gray-100 dark:bg-gray-800 text-[11px] px-3 py-1.5 rounded-2xl font-medium text-gray-700 dark:text-gray-300"
    >
      {{ filter.label }}
      <button
        type="button"
        @click="$emit('remove', filter.key)"
        class="text-gray-400 hover:text-red-500 transition-colors ml-0.5"
      >
        &#10005;
      </button>
    </span>
    <button
      type="button"
      @click="$emit('clear-all')"
      class="text-[11px] font-medium text-blue-600 hover:text-blue-700 hover:underline transition-colors dark:text-blue-400 dark:hover:text-blue-300"
    >
      Reset Filter
    </button>
  </div>
</template>

<script setup lang="ts">
export interface FilterChip {
  key: string;
  label: string;
}

defineProps<{
  filters: FilterChip[];
}>();

defineEmits<{
  (e: "remove", key: string): void;
  (e: "clear-all"): void;
}>();
</script>
