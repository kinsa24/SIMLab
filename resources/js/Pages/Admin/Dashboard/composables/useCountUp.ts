import { ref, watch, onUnmounted } from "vue";

/**
 * Angka naik dari 0 ke target via rAF — hanya saat `aktif` true.
 * Saat aktif false (navigasi biasa) nilainya langsung target tanpa animasi.
 */
export function useCountUp(target: () => number, aktif: () => boolean, durasiMs = 1000) {
    const nilai = ref(target());

    let raf = 0;

    function mulai() {
        cancelAnimationFrame(raf);
        const tujuan = target();
        const mulaiWaktu = performance.now();

        function step(now: number) {
            const t = Math.min(1, (now - mulaiWaktu) / durasiMs);
            // ease-out cubic
            const e = 1 - (1 - t) ** 3;
            nilai.value = Math.round(tujuan * e);
            if (t < 1) raf = requestAnimationFrame(step);
        }

        raf = requestAnimationFrame(step);
    }

    watch(
        () => [target(), aktif()] as const,
        ([tujuan, harusAnimasi]) => {
            cancelAnimationFrame(raf);
            if (harusAnimasi) {
                nilai.value = 0;
                mulai();
            } else {
                nilai.value = tujuan;
            }
        },
        { immediate: true },
    );

    onUnmounted(() => cancelAnimationFrame(raf));

    return { nilai };
}
