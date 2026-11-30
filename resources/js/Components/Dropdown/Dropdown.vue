<script setup lang="ts">
import { ref, nextTick, onMounted, onBeforeUnmount } from "vue";

const props = withDefaults(
    defineProps<{
        align?: "left" | "right";
        width?: string;
        closeOnClick?: boolean;
        fixed?: boolean;
    }>(),
    {
        align: "right",
        width: "48",
        closeOnClick: false,
        fixed: false,
    },
);

const open = ref(false);
const dropdownRef = ref<HTMLElement | null>(null);
const menuStyle = ref<Record<string, string>>({});

const toggle = () => {
    if (!open.value && props.fixed) {
        updatePosition();
    }

    open.value = !open.value;

    // Lebar menu mengikuti konten (auto-fit) → posisi dihitung ulang setelah render
    if (open.value) {
        nextTick(() => updatePosition());
    }
};

const close = () => {
    open.value = false;
};

function updatePosition() {
    const trigger = dropdownRef.value?.querySelector("button");
    if (!trigger) return;

    const rect = trigger.getBoundingClientRect();
    // Ukur menu asli (sudah dirender) supaya lebar auto-fit tetap rata kanan & tidak keluar layar
    const menu = document.querySelector("[data-dropdown-menu]");
    const menuWidth = menu instanceof HTMLElement ? menu.offsetWidth : 192;

    if (props.align === "right") {
        menuStyle.value = {
            top: `${rect.bottom + 8}px`,
            left: `${Math.max(rect.right - menuWidth, 8)}px`,
        };
    } else {
        menuStyle.value = {
            top: `${rect.bottom + 8}px`,
            left: `${Math.max(rect.left, 8)}px`,
        };
    }
}

const handleResizeOrScroll = () => {
    if (open.value && props.fixed) {
        updatePosition();
    }
};

const handleClickOutside = (event: MouseEvent) => {
    if (
        dropdownRef.value &&
        event.target instanceof Node &&
        dropdownRef.value.contains(event.target)
    ) {
        return;
    }

    const menu = document.querySelector("[data-dropdown-menu]");
    if (
        menu &&
        event.target instanceof Node &&
        menu.contains(event.target)
    ) {
        return;
    }

    close();
};

onMounted(() => {
    document.addEventListener("click", handleClickOutside);
    window.addEventListener("resize", handleResizeOrScroll);
    window.addEventListener("scroll", handleResizeOrScroll, true);
});
onBeforeUnmount(() => {
    document.removeEventListener("click", handleClickOutside);
    window.removeEventListener("resize", handleResizeOrScroll);
    window.removeEventListener("scroll", handleResizeOrScroll, true);
});
</script>

<template>
    <div ref="dropdownRef" class="relative inline-block text-left">
        <div @click="toggle" class="inline-flex">
            <slot name="trigger" />
        </div>

        <Teleport to="body">
            <div
                v-if="open"
                data-dropdown-menu
                @click="props.closeOnClick ? close() : undefined"
                :style="props.fixed ? menuStyle : undefined"
                :class="[
                    'z-50 divide-y divide-gray-100 overflow-hidden rounded-xl bg-white shadow-xl ring-1 ring-black/5 dark:divide-gray-700 dark:bg-gray-900',
                    props.fixed ? 'fixed' : 'absolute mt-2 origin-top-right',
                    !props.fixed && props.align === 'right' ? 'right-0' : '',
                    !props.fixed && props.align !== 'right' ? 'left-0' : '',
                ]"
            >
                <slot name="content" />
            </div>
        </Teleport>
    </div>
</template>
