import { computed, onScopeDispose, ref } from "vue";

/** Detik menjadi teks "mm:ss" (atau "h:mm:ss" bila lebih dari satu jam). */
export function formatDurasi(totalDetik: number): string {
    const detik = Math.max(0, Math.floor(totalDetik));
    const jam = Math.floor(detik / 3600);
    const menit = Math.floor((detik % 3600) / 60);
    const sisa = detik % 60;
    const dua = (angka: number): string => String(angka).padStart(2, "0");

    return jam > 0 ? `${jam}:${dua(menit)}:${dua(sisa)}` : `${dua(menit)}:${dua(sisa)}`;
}

/**
 * Hitung mundur realtime berbasis deadline absolut, bukan pengurangan manual.
 *
 * - Interval 250 ms, jadi angka tidak melenceng walau tab sempat tidur.
 * - Saat tab kembali aktif (`visibilitychange` / `focus`) langsung disinkronkan.
 * - Berhenti otomatis di 00:00 dan timer dibersihkan.
 * - `serverNow` (ISO dari server) dipakai untuk mengoreksi jam perangkat
 *   yang tidak akurat.
 */
export function useHitungMundur() {
    const sisa = ref(0);
    const aktif = computed(() => sisa.value > 0);
    const teks = computed(() => formatDurasi(sisa.value));

    let deadline = 0;
    let timer: number | undefined;
    let offset = 0;

    const sekarang = (): number => Date.now() + offset;

    const hentikan = (): void => {
        if (timer !== undefined) {
            window.clearInterval(timer);
            timer = undefined;
        }
    };

    const hitung = (): void => {
        sisa.value = Math.max(0, Math.ceil((deadline - sekarang()) / 1000));

        if (sisa.value === 0) hentikan();
    };

    const mulai = (detik: number, serverNow?: string | null): void => {
        hentikan();

        offset = serverNow ? new Date(serverNow).getTime() - Date.now() : 0;
        deadline = sekarang() + Math.max(0, Math.floor(detik)) * 1000;

        hitung();

        if (sisa.value > 0) {
            timer = window.setInterval(hitung, 250);
        }
    };

    const sinkronkan = (): void => {
        if (deadline > 0) hitung();
    };

    if (typeof window !== "undefined") {
        document.addEventListener("visibilitychange", sinkronkan);
        window.addEventListener("focus", sinkronkan);
    }

    onScopeDispose(() => {
        hentikan();

        if (typeof window !== "undefined") {
            document.removeEventListener("visibilitychange", sinkronkan);
            window.removeEventListener("focus", sinkronkan);
        }
    });

    return { sisa, aktif, teks, mulai, hentikan };
}
