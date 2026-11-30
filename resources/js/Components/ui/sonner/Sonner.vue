<script setup lang="ts">
import "vue-sonner/style.css";
import { Toaster } from "vue-sonner";

const TOAST_DURATION = 3000;
</script>

<template>
    <Teleport to="body">
        <Toaster
            position="top-right"
            rich-colors
            :duration="TOAST_DURATION"
            :visible-toasts="4"
            :gap="8"
            :offset="12"
            :mobile-offset-y="12"
            :toast-options="{
                style: {
                    '--toast-progress-duration': `${TOAST_DURATION}ms`,
                },
            }"
        />
    </Teleport>
</template>

<style>
section[data-sonner-toaster] [data-sonner-toast][data-styled=''] ,
section[data-sonner-toaster] [data-sonner-toast][data-styled='true'] {
    position: relative;
    overflow: hidden;
    font-family: inherit;
    font-size: 12px;
    padding: 10px 12px;
    gap: 8px;
}

[data-sonner-toast][data-styled='true'] [data-title],
section[data-sonner-toaster] [data-sonner-toast][data-styled='true'] [data-title] {
    font-size: 13.5px;
    font-weight: 400;
    line-height: 18px;
}

[data-sonner-toast][data-styled='true'] [data-description],
section[data-sonner-toaster] [data-sonner-toast][data-styled='true'] [data-description] {
    font-size: 12px;
    font-weight: 400;
    line-height: 16px;
    opacity: 0.85;
}

[data-sonner-toast] [data-sonner-icon],
[data-sonner-toast] [data-icon] svg {
    width: 16px;
    height: 16px;
}

/* Progress bar toast (dari kanan ke kiri) — pakai ::before agar tidak
   bentrok dengan ::after internal sonner (data-expanded spacer saat hover).
   Catatan: di vue-sonner, data-sonner-toaster ada di <ol>, bukan <section> */
ol[data-sonner-toaster]
    [data-sonner-toast]:not([data-swiping='true']):not([data-removed='true'])::before {
    content: "";
    position: absolute;
    left: 0;
    bottom: 0;
    height: 2px;
    width: 100%;
    background: currentColor;
    opacity: 0.4;
    transform-origin: left;
    animation: sonner-progress-shrink
        var(--toast-progress-duration, 4000ms) linear forwards;
    z-index: 1;
}

ol[data-sonner-toaster]
    [data-sonner-toast]:not([data-swiping='true']):not([data-removed='true']):hover::before {
    animation-play-state: paused;
}

@keyframes sonner-progress-shrink {
    from {
        transform: scaleX(1);
    }
    to {
        transform: scaleX(0);
    }
}
</style>