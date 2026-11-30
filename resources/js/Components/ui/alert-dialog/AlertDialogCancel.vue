<script setup lang="ts">
import type { ClassValue } from "clsx";
import type { AsTag } from "reka-ui";
import type { Component } from "vue";
import { reactiveOmit } from "@vueuse/core";
import { AlertDialogCancel } from "reka-ui";
import { cn } from "@/lib/utils";
import { buttonVariants } from '@/Components/ui/button';

const props = defineProps<{
  asChild?: boolean;
  as?: Component | AsTag;
  class?: ClassValue;
}>();

const delegatedProps = reactiveOmit(props, "class");
</script>

<template>
  <AlertDialogCancel
    v-bind="delegatedProps"
    :class="
      cn(buttonVariants({ variant: 'outline' }), 'mt-2 sm:mt-0', props.class)
    "
  >
    <slot />
  </AlertDialogCancel>
</template>
