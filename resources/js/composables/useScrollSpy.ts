import { onBeforeUnmount, onMounted, ref, watch, type Ref } from "vue";

/**
 * Highlight menu navbar sesuai section yang sedang terlihat.
 * Perhitungan berbasis posisi scroll (bukan IntersectionObserver) agar tetap
 * akurat saat memakai gulir halus / programatik.
 *
 * `offset` = kira-kira tinggi navbar; section dianggap aktif saat tepi atasnya
 * sudah melewati batas ini.
 */
export function useScrollSpy(ids: Ref<string[]> | string[], offset = 96) {
    const daftar = Array.isArray(ids) ? (ref(ids) as Ref<string[]>) : ids;
    const active = ref<string>(daftar.value[0] ?? "");
    let raf = 0;

    /**
     * Ambil section terakhir yang tepi atasnya sudah melewati bawah navbar.
     */
    const hitung = () => {
        raf = 0;

        const mark = offset; // kira-kira tinggi navbar
        const toleransi = 2; // aman terhadap pembulatan posisi scroll
        let terpilih = daftar.value[0] ?? "";

        for (const id of daftar.value) {
            const el = document.getElementById(id);

            if (!el) {
                continue;
            }

            if (el.getBoundingClientRect().top - mark <= toleransi) {
                terpilih = id;
            }
        }

        active.value = terpilih;
    };

    const jadwalkan = () => {
        if (raf) {
            return;
        }

        raf = requestAnimationFrame(hitung);
    };

    watch(daftar, () => jadwalkan(), { flush: "post" });

    onMounted(() => {
        hitung();
        window.addEventListener("scroll", jadwalkan, { passive: true });
        window.addEventListener("scrollend", jadwalkan);
        window.addEventListener("resize", jadwalkan);
    });

    onBeforeUnmount(() => {
        if (raf) {
            cancelAnimationFrame(raf);
        }

        window.removeEventListener("scroll", jadwalkan);
        window.removeEventListener("scrollend", jadwalkan);
        window.removeEventListener("resize", jadwalkan);
    });

    return { active };
}
