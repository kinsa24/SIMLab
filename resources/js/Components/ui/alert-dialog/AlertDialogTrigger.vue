<script setup lang="ts">
import type { AsTag } from "reka-ui";
import type { Component } from "vue";
import { AlertDialogTrigger } from "reka-ui";

const props = defineProps<{
  asChild?: boolean;
  as?: Component | AsTag;
}>();
</script>

<template>
  <AlertDialogTrigger v-bind="props">
    <slot />
  </AlertDialogTrigger>
</template>
