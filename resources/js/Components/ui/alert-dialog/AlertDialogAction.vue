<script setup lang="ts">
import type { ClassValue } from "clsx";
import type { AsTag } from "reka-ui";
import type { Component } from "vue";
import { reactiveOmit } from "@vueuse/core";
import { AlertDialogAction } from "reka-ui";
import { cn } from "@/lib/utils";
import { buttonVariants } from "@/Components/ui/button";

const props = defineProps<{
  asChild?: boolean;
  as?: Component | AsTag;
  class?: ClassValue;
}>();

const delegatedProps = reactiveOmit(props, "class");
</script>

<template>
  <AlertDialogAction
    v-bind="delegatedProps"
    :class="cn(buttonVariants(), props.class)"
  >
    <slot />
  </AlertDialogAction>
</template>
