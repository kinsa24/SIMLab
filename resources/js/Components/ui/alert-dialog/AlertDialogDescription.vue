<script setup lang="ts">
import type { ClassValue } from "clsx";
import type { AsTag } from "reka-ui";
import type { Component } from "vue";
import { reactiveOmit } from "@vueuse/core";
import { AlertDialogDescription } from "reka-ui";
import { cn } from "@/lib/utils";

const props = defineProps<{
  asChild?: boolean;
  as?: Component | AsTag;
  class?: ClassValue;
}>();

const delegatedProps = reactiveOmit(props, "class");
</script>

<template>
  <AlertDialogDescription
    v-bind="delegatedProps"
    :class="cn('text-xs sm:text-sm text-muted-foreground', props.class)"
  >
    <slot />
  </AlertDialogDescription>
</template>
