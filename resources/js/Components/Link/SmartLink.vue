<script setup lang="ts">
import { computed } from "vue";
import { Link, usePage } from "@inertiajs/vue3";

const props = defineProps<{
    href: string;
}>();

defineSlots<{
    default(props: { active: boolean }): void;
}>();

const page = usePage();

const normalize = (url: string): string => {
    const [path, query] = url.split("?");
    const cleanPath =
        path.length > 1 && path.endsWith("/") ? path.slice(0, -1) : path;
    return query ? `${cleanPath}?${query}` : cleanPath;
};

const isActive = computed(
    () => normalize(props.href) === normalize(page.url),
);
</script>

<template>
    <Link v-if="!isActive" :href="href" v-bind="$attrs">
        <slot :active="isActive" />
    </Link>
    <a v-else aria-current="page" class="cursor-pointer" v-bind="$attrs">
        <slot :active="isActive" />
    </a>
</template>
