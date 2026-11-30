<script setup lang="ts">
import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";
import { useUserRoute } from "@/composables/useUserRoute";

const page = usePage();
const to = useUserRoute();

const isFaq = computed(() => {
    const url = (page.url ?? "").split("?")[0].replace(/\/+$/, "");
    return url === to("faq");
});
</script>

<template>
    <footer
        class="px-6 py-6 text-center text-xs"
        :class="
            isFaq
                ? 'bg-[#E8F0FB] text-gray-500 dark:bg-[#16233A] dark:text-gray-400'
                : 'text-gray-500 dark:text-gray-400'
        "
    >
        © {{ new Date().getFullYear() }} SIM Lab JTIK. All rights reserved.
    </footer>
</template>
