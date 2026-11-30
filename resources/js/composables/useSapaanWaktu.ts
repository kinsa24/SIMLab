import { computed, onScopeDispose, ref } from "vue";

const TZ = "Asia/Makassar";

function bacaJam(): number {
    return Number(
        new Intl.DateTimeFormat("en-GB", {
            timeZone: TZ,
            hour: "2-digit",
            hour12: false,
        }).format(new Date()),
    );
}

function bacaTanggal(): string {
    return new Intl.DateTimeFormat("id-ID", {
        timeZone: TZ,
        weekday: "long",
        day: "numeric",
        month: "long",
        year: "numeric",
    }).format(new Date());
}

/**
 * Sapaan & tanggal realtime zona Asia/Makassar (WITA).
 * Rentang: pagi 04.00–10.59 · siang 11.00–14.59 · sore 15.00–17.59 · malam 18.00–03.59.
 * Interval 30 detik agar pergantian tanggal/jam maksimal terlambat 30 detik.
 */
export function useSapaanWaktu() {
    const tick = ref(Date.now());
    const timer = window.setInterval(() => {
        tick.value = Date.now();
    }, 30_000);

    onScopeDispose(() => window.clearInterval(timer));

    const sapaan = computed(() => {
        void tick.value;
        const h = bacaJam();
        if (h >= 4 && h < 11) return "Selamat pagi";
        if (h >= 11 && h < 15) return "Selamat siang";
        if (h >= 15 && h < 18) return "Selamat sore";
        return "Selamat malam";
    });

    const tanggal = computed(() => {
        void tick.value;
        return bacaTanggal();
    });

    return { sapaan, tanggal };
}
