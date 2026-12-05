<script setup lang="ts">
import { computed } from "vue";

const props = withDefaults(
    defineProps<{
        jtik?: boolean;
        variant?: "auto" | "light" | "dark";
    }>(),
    { jtik: true, variant: "auto" },
);

// "Lab" digeser ke kanan untuk memberi ruang tanda hubung SIM-Lab
const LAB_SHIFT = 22;
const JTIK_X = 502;
const JTIK_END = JTIK_X + 182;

const viewBox = computed(() =>
    props.jtik ? `181 28 ${JTIK_END + 6 - 181} 94` : "181 28 304 94",
);

// Subjudul selebar logo sampai ujung kanan JTIK
const subLength = computed(() => (props.jtik ? JTIK_END - 183 : 299));
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        class="lg-root"
        :class="[
            variant === 'dark'
                ? 'lg-force-dark'
                : variant === 'light'
                  ? 'lg-force-light'
                  : '',
        ]"
        :viewBox="viewBox"
        role="img"
        aria-label="SIM-Lab JTIK - Sistem Informasi Manajemen Laboratorium"
    >
        <g class="lg-text" fill="#0F172A">
            <!-- SIM -->
            <path
                d="M207.6 96Q199.7 96 194.1 93.5Q188.5 91.1 185.6 86.5Q182.7 81.8 182.7 75.3H196.4Q196.5 78.1 197.9 80.2Q199.3 82.2 201.8 83.3Q204.3 84.4 207.8 84.4Q210.8 84.4 213.1 83.6Q215.4 82.8 216.6 81.3Q217.9 79.8 217.9 77.9Q217.9 76.2 216.8 74.9Q215.8 73.7 213.5 72.7Q211.2 71.8 207.6 71L201.5 69.8Q192.7 68 188.3 63.7Q183.8 59.4 183.8 52.9Q183.8 47.3 186.8 43.2Q189.8 39 195 36.6Q200.3 34.3 207.3 34.3Q214.5 34.3 219.7 36.6Q224.9 39 227.7 43.4Q230.6 47.7 230.8 53.9H217.5Q217.2 50.1 214.5 48Q211.8 45.9 207.5 45.9Q204.8 45.9 202.8 46.7Q200.7 47.5 199.5 48.9Q198.3 50.3 198.3 52.2Q198.3 53.9 199.3 55Q200.3 56.2 202.4 57.1Q204.6 58 207.9 58.7L213.2 59.7Q218.2 60.7 221.8 62.2Q225.3 63.7 227.6 65.8Q230 67.9 231.1 70.6Q232.2 73.4 232.2 76.9Q232.2 82.8 229.2 87.1Q226.3 91.4 220.8 93.7Q215.3 96 207.6 96ZM253.1 35.3V95H238.7V35.3ZM260.8 95V35.3H282.2L289.9 58.7Q290.5 60.9 291.4 63.9Q292.3 67 293.2 70.4Q294.1 73.8 294.9 76.9Q295.7 79.9 296.2 82.1H292.5Q293 79.9 293.8 76.9Q294.6 73.8 295.5 70.4Q296.4 67 297.3 63.9Q298.2 60.9 298.8 58.7L306.4 35.3H327.7V95H313.6V69.1Q313.6 67.1 313.7 64.1Q313.8 61.1 313.9 57.6Q314 54.2 314.1 50.6Q314.2 47 314.2 43.9H315.8Q315 47.2 314 50.8Q313 54.4 312 57.8Q311.1 61.3 310.2 64.2Q309.4 67.2 308.8 69.1L300.2 95H288.5L279.8 69.1Q279.2 67.2 278.3 64.2Q277.4 61.3 276.4 57.8Q275.5 54.4 274.4 50.8Q273.4 47.2 272.5 43.9H274.4Q274.4 47 274.5 50.6Q274.6 54.2 274.7 57.6Q274.8 61.1 274.9 64.1Q275 67.1 275 69.1V95Z"
            />

            <!-- Tanda hubung -->
            <rect x="334" y="61.5" width="20" height="7" />

            <!-- Lab -->
            <path
                :transform="`translate(${LAB_SHIFT} 0)`"
                d="M337.8 95V35.3H343.3V90.1H372.7V95ZM392.6 95.6Q388.5 95.6 385.2 94.3Q381.9 92.9 379.9 90.1Q377.9 87.3 377.9 83.2Q377.9 79.9 379.2 77.7Q380.5 75.5 382.8 74.2Q385 72.8 388.2 72.1Q391.3 71.3 395 70.8Q399 70.3 401.5 69.9Q404 69.5 405.2 68.7Q406.4 67.9 406.4 66.3V65.6Q406.4 63 405 61Q403.7 58.9 401.3 57.7Q398.8 56.5 395.6 56.5Q392.4 56.5 389.8 57.7Q387.3 58.8 385.8 60.8Q384.3 62.8 384.1 65.3H378.9Q379 61.5 381.2 58.5Q383.4 55.4 387.1 53.7Q390.8 51.9 395.6 51.9Q399.1 51.9 402 52.9Q405 53.9 407.1 55.7Q409.2 57.6 410.3 60.1Q411.5 62.6 411.5 65.6V95H406.4V88.1H406.2Q405.3 90 403.6 91.8Q401.8 93.5 399.1 94.6Q396.4 95.6 392.6 95.6ZM393.2 91Q397.4 91 400.4 89.4Q403.3 87.7 404.8 84.9Q406.4 82.1 406.4 78.5V72.5Q405.8 73 404.7 73.4Q403.6 73.8 402.1 74.1Q400.6 74.5 398.7 74.8Q396.9 75 394.8 75.3Q391.3 75.8 388.7 76.7Q386 77.7 384.6 79.3Q383.2 80.9 383.2 83.4Q383.2 85.8 384.5 87.5Q385.8 89.2 388 90.1Q390.3 91 393.2 91ZM441.3 95.7Q438.1 95.7 435.3 94.7Q432.5 93.7 430.4 91.7Q428.2 89.7 426.9 87H426.8V95H421.8V35.3H426.9V60.7H427Q428.2 57.9 430.3 56Q432.4 54 435.3 53Q438.1 51.9 441.3 51.9Q446.7 51.9 450.9 54.7Q455 57.4 457.4 62.3Q459.7 67.3 459.7 73.8Q459.7 80.4 457.4 85.3Q455 90.2 450.9 93Q446.7 95.7 441.3 95.7ZM440.6 91Q444.6 91 447.7 89Q450.9 87 452.7 83.2Q454.5 79.3 454.5 73.8Q454.5 68.3 452.7 64.5Q450.9 60.6 447.7 58.6Q444.6 56.6 440.6 56.6Q436.3 56.6 433.2 58.7Q430 60.8 428.3 64.7Q426.6 68.6 426.6 73.8Q426.6 79.1 428.3 82.9Q430 86.8 433.2 88.9Q436.3 91 440.6 91Z"
            />
        </g>

        <text
            class="lg-sub"
            x="183"
            y="115"
            font-family="'Inter Variable', Inter, 'Segoe UI', Arial, sans-serif"
            font-size="15"
            font-weight="500"
            fill="#475569"
            :textLength="subLength"
            lengthAdjust="spacing"
        >
            SISTEM INFORMASI MANAJEMEN LABORATORIUM
        </text>

        <text
            v-if="jtik"
            class="lg-jtik"
            :x="JTIK_X"
            y="95.5"
            font-family="'Inter Variable', Inter, 'Segoe UI', Arial, sans-serif"
            font-size="84"
            font-weight="600"
            fill="#0F172A"
            textLength="182"
            lengthAdjust="spacingAndGlyphs"
        >
            JTIK
        </text>
    </svg>
</template>

<style scoped>
.lg-root {
    --lg-text: #1e314e;
    --lg-sub: #475569;
}

.lg-root.dark,
:where(.dark) .lg-root {
    --lg-text: #f8fafc;
    --lg-sub: #94a3b8;
}

.lg-root.lg-force-dark {
    --lg-text: #f8fafc;
    --lg-sub: #94a3b8;
}

.lg-root.lg-force-light {
    --lg-text: #1e314e;
    --lg-sub: #475569;
}

.lg-text,
.lg-jtik {
    fill: var(--lg-text);
}

.lg-sub {
    fill: var(--lg-sub);
}
</style>
