<script setup lang="ts">
import { computed, ref, watch } from "vue";
import { useResizeObserver } from "@vueuse/core";
import FilterDropdown from "@/Components/Select/FilterDropdown.vue";
import type { FeedbackRatingOption, GrafikFeedback } from "@/types/models";

const props = defineProps<{
    grafik: GrafikFeedback;
    ratingOptions: FeedbackRatingOption[];
}>();

/**
 * Warna tiap tingkat kepuasan, dari terendah (Sangat Tidak Puas, merah) ke
 * tertinggi (Sangat Puas, hijau). `hex` untuk isi potongan donut, `dot` untuk
 * titik legenda (kelas Tailwind agar ikut mode gelap).
 */
const WARNA: Record<number, { hex: string; dot: string }> = {
    1: { hex: "#ef4444", dot: "bg-red-500" },
    2: { hex: "#f97316", dot: "bg-orange-500" },
    3: { hex: "#facc15", dot: "bg-yellow-400" },
    4: { hex: "#84cc16", dot: "bg-lime-500" },
    5: { hex: "#10b981", dot: "bg-emerald-500" },
};

const WARNA_DEFAULT = { hex: "#94a3b8", dot: "bg-gray-400" };

const kosong = computed(() => props.grafik.tahun.length === 0);

// --------------------------------------------------------
// Filter tahun & kategori (default: semua)
// --------------------------------------------------------

const tahunTerpilih = ref<string>("");
const kategoriTerpilih = ref<string>("");

const tahunOptions = computed(() => props.grafik.tahun.map((t) => ({ id: String(t), label: `Tahun ${t}` })));
const kategoriOptions = computed(() => props.grafik.kategori.map((k) => ({ id: String(k.id), label: k.nama })));

// --------------------------------------------------------
// Distribusi rating 1–5 sesuai filter
// --------------------------------------------------------

const distribusi = computed<Record<number, number>>(() => {
    const buckets: Record<number, number> = { 1: 0, 2: 0, 3: 0, 4: 0, 5: 0 };

    for (const sel of props.grafik.sel) {
        if (tahunTerpilih.value !== "" && String(sel.tahun) !== tahunTerpilih.value) continue;
        if (kategoriTerpilih.value !== "" && String(sel.kategori_id) !== kategoriTerpilih.value) continue;

        buckets[sel.rating] = (buckets[sel.rating] ?? 0) + sel.jumlah;
    }

    return buckets;
});

const total = computed(() => Object.values(distribusi.value).reduce((jumlah, n) => jumlah + n, 0));

/** Satu baris legenda: titik warna + label + jumlah, urut menurun (Sangat Puas → Sangat Tidak Puas). */
const legenda = computed(() =>
    [...props.ratingOptions].reverse().map((opt) => ({
        rating: opt.value,
        label: opt.label,
        warna: WARNA[opt.value] ?? WARNA_DEFAULT,
        jumlah: distribusi.value[opt.value] ?? 0,
    })),
);

/** Hanya tingkat yang punya nilai, dipakai untuk menggambar potongan donut. */
const potongan = computed(() =>
    [...props.ratingOptions]
        .reverse()
        .map((opt) => ({
            rating: opt.value,
            label: opt.label,
            jumlah: distribusi.value[opt.value] ?? 0,
            warna: WARNA[opt.value] ?? WARNA_DEFAULT,
        }))
        .filter((p) => p.jumlah > 0),
);

// --------------------------------------------------------
// Ukur area grafik
// --------------------------------------------------------

const areaRef = ref<HTMLElement | null>(null);
const lebarArea = ref(0);
const tinggiArea = ref(0);

useResizeObserver(areaRef, (entries) => {
    const entry = entries[0];
    if (!entry) return;

    lebarArea.value = entry.contentRect.width;
    tinggiArea.value = entry.contentRect.height;
});

// --------------------------------------------------------
// Geometri donut
// --------------------------------------------------------

/** Titik pada lingkaran radius `r`, sudut `a` (0 = kanan, searah jarum jam di SVG). */
function titik(cx: number, cy: number, r: number, a: number): [number, number] {
    return [cx + r * Math.cos(a), cy + r * Math.sin(a)];
}

/** Potongan cincin (anulus) dari sudut a0 ke a1. */
function sektorPath(cx: number, cy: number, rOuter: number, rInner: number, a0: number, a1: number): string {
    const besar = a1 - a0 > Math.PI ? 1 : 0;
    const [x0, y0] = titik(cx, cy, rOuter, a0);
    const [x1, y1] = titik(cx, cy, rOuter, a1);
    const [x2, y2] = titik(cx, cy, rInner, a1);
    const [x3, y3] = titik(cx, cy, rInner, a0);

    return `M ${x0} ${y0} A ${rOuter} ${rOuter} 0 ${besar} 1 ${x1} ${y1} L ${x2} ${y2} A ${rInner} ${rInner} 0 ${besar} 0 ${x3} ${y3} Z`;
}

/** Cincin penuh (satu potongan 100%) — dua busur masing-masing tepi luar & dalam. */
function cincinPath(cx: number, cy: number, rOuter: number, rInner: number): string {
    const [otx, oty] = titik(cx, cy, rOuter, -Math.PI / 2);
    const [obx, oby] = titik(cx, cy, rOuter, Math.PI / 2);
    const [itx, ity] = titik(cx, cy, rInner, -Math.PI / 2);
    const [ibx, iby] = titik(cx, cy, rInner, Math.PI / 2);

    return `M ${otx} ${oty} A ${rOuter} ${rOuter} 0 1 1 ${obx} ${oby} A ${rOuter} ${rOuter} 0 1 1 ${otx} ${oty} L ${itx} ${ity} A ${rInner} ${rInner} 0 1 0 ${ibx} ${iby} A ${rInner} ${rInner} 0 1 0 ${itx} ${ity} Z`;
}

const tampilan = computed(() => {
    const lebar = lebarArea.value;
    const tinggi = tinggiArea.value;

    if (lebar <= 0 || tinggi <= 0 || total.value <= 0) return null;

    const cx = lebar / 2;
    const cy = tinggi / 2;
    // Ruang untuk potongan yang "memuncak" saat hover.
    const rOuter = Math.min(lebar, tinggi) / 2 - 10;
    const rInner = rOuter * 0.62;

    if (rOuter <= 4) return null;

    let sudut = -Math.PI / 2;
    const bagian = potongan.value.map((p) => {
        const porsi = p.jumlah / total.value;
        const a0 = sudut;
        const a1 = sudut + porsi * Math.PI * 2;
        sudut = a1;

        return { ...p, a0, a1, porsi };
    });

    return { lebar, tinggi, cx, cy, rOuter, rInner, bagian, cincin: bagian.length === 1 };
});

/** Path potongan, dengan radius luar membesar saat jadi slice aktif. */
function pathPotongan(index: number): string {
    const t = tampilan.value;
    if (!t) return "";

    const p = t.bagian[index];
    const rOuter = t.rOuter + (aktif.value === index ? 7 : 0);

    if (t.cincin) {
        return cincinPath(t.cx, t.cy, rOuter, t.rInner);
    }

    return sektorPath(t.cx, t.cy, rOuter, t.rInner, p.a0, p.a1);
}

// --------------------------------------------------------
// Hover / tap — tooltip mengikuti kursor
// --------------------------------------------------------

const aktif = ref<number | null>(null);
const posisi = ref({ x: 0, y: 0 });

watch([tahunTerpilih, kategoriTerpilih], () => {
    aktif.value = null;
});

const cardRef = ref<HTMLElement | null>(null);

function masuk(index: number, event: MouseEvent) {
    const rect = cardRef.value?.getBoundingClientRect();
    if (rect) {
        posisi.value = { x: event.clientX - rect.left, y: event.clientY - rect.top };
    }

    aktif.value = index;
}

function keluar() {
    aktif.value = null;
}

const tooltip = computed(() => {
    if (aktif.value === null || !tampilan.value) return null;

    const p = tampilan.value.bagian[aktif.value];
    if (!p) return null;

    // Tooltip diposisikan relatif terhadap kartu (bukan area donut yang sempit)
    // agar bisa mengikuti kursor tanpa terpaku di satu sisi.
    const lebarKartu = cardRef.value?.clientWidth ?? 300;
    const tinggiKartu = cardRef.value?.clientHeight ?? 320;
    const lebarTooltip = 132;
    const tinggiTooltip = 62;

    const x = Math.min(Math.max(posisi.value.x + 14, 4), Math.max(4, lebarKartu - lebarTooltip - 4));
    let y = posisi.value.y + 14;
    if (y + tinggiTooltip > tinggiKartu - 4) {
        y = Math.max(4, posisi.value.y - tinggiTooltip - 14);
    }

    return {
        x,
        y,
        label: p.label,
        jumlah: p.jumlah,
        persen: Math.round(p.porsi * 100),
        warna: p.warna.hex,
    };
});
</script>

<template>
    <div
        ref="cardRef"
        class="relative flex h-80 flex-col rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-5 dark:border-gray-800 dark:bg-gray-900"
    >
        <!-- Header -->
        <div class="flex shrink-0 items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-sm font-semibold text-gray-800 dark:text-white/90">Grafik Feedback</p>
                <p class="text-[11px] text-gray-400 dark:text-gray-500">Distribusi kepuasan tiap jawaban</p>
            </div>
        </div>

        <!-- Filter tahun & kategori -->
        <div v-if="!kosong" class="mt-2 flex shrink-0 items-center gap-2">
            <div class="min-w-0 flex-1">
                <FilterDropdown
                    v-model="tahunTerpilih"
                    :options="tahunOptions"
                    placeholder="Semua Tahun"
                    id="filter-tahun-feedback"
                    compact
                    no-min-width
                />
            </div>
            <div class="min-w-0 flex-1">
                <FilterDropdown
                    v-model="kategoriTerpilih"
                    :options="kategoriOptions"
                    placeholder="Semua Kategori"
                    id="filter-kategori-feedback"
                    compact
                    no-min-width
                />
            </div>
        </div>

        <!-- Kondisi kosong -->
        <div v-if="total === 0" class="flex min-h-0 flex-1 items-center justify-center">
            <p class="text-[12px] text-gray-400 dark:text-gray-500">Belum ada data feedback.</p>
        </div>

        <!-- Legenda (kiri) + donut (kanan) -->
        <div v-else class="mt-2 flex min-h-0 flex-1 items-stretch gap-2">
            <!-- Legenda: daftar menurun (Sangat Puas → Sangat Tidak Puas) -->
            <ul class="shrink-0 self-center space-y-1">
                <li v-for="item in legenda" :key="item.rating" class="flex items-center gap-1.5 text-xs text-gray-600 dark:text-gray-300">
                    <span class="inline-block h-2.5 w-2.5 shrink-0 rounded-full" :class="item.warna.dot"></span>
                    <span class="whitespace-nowrap">{{ item.label }}</span>
                    <span class="shrink-0 pl-1 min-w-4 text-right font-medium tabular-nums text-gray-800 dark:text-white/90">{{
                        item.jumlah
                    }}</span>
                </li>
            </ul>

            <!-- Area donut -->
            <div ref="areaRef" class="relative min-h-0 min-w-0 flex-1">
                <svg
                    v-if="tampilan"
                    :viewBox="`0 0 ${tampilan.lebar} ${tampilan.tinggi}`"
                    class="block h-full w-full overflow-visible"
                    aria-label="Grafik donut distribusi kepuasan feedback"
                    @mouseleave="keluar()"
                >
                    <path
                        v-for="(p, i) in tampilan.bagian"
                        :key="p.rating"
                        :d="pathPotongan(i)"
                        :fill="p.warna.hex"
                        class="cursor-pointer stroke-white transition-all duration-150 dark:stroke-gray-900"
                        stroke-width="2"
                        @mousemove="masuk(i, $event)"
                        @mouseenter="aktif = i"
                    />
                </svg>

                <!-- Label total di tengah donut dinonaktifkan. Untuk mengaktifkan kembali, hapus pembungkus komentar ini lalu simpan: -->
                 <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center"><span class="text-[26px] font-semibold leading-none text-gray-800 dark:text-white/90">{{ total }}</span><span class="mt-0.5 text-[10px] text-gray-400 dark:text-gray-500">feedback</span></div>
            </div>
        </div>

        <!-- Tooltip mengikuti kursor (relatif terhadap kartu) -->
        <div
            v-if="tooltip"
            class="pointer-events-none absolute z-10 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 shadow-lg dark:border-gray-800 dark:bg-gray-900"
            :style="{ left: `${tooltip.x}px`, top: `${tooltip.y}px`, width: '132px' }"
        >
            <p class="flex items-center gap-1.5 text-[10px] font-semibold text-gray-800 dark:text-white/90">
                <span class="inline-block h-2 w-2 shrink-0 rounded-full" :style="{ backgroundColor: tooltip.warna }"></span>
                {{ tooltip.label }}
            </p>
            <p class="mt-0.5 text-[10px] text-gray-500 dark:text-gray-400">{{ tooltip.jumlah }} feedback</p>
            <p class="text-[10px] text-gray-500 dark:text-gray-400">{{ tooltip.persen }}% dari total</p>
        </div>
    </div>
</template>
