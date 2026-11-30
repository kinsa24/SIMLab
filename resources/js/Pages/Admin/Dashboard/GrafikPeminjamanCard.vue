<script setup lang="ts">
import { computed, ref, watch } from "vue";
import { useResizeObserver } from "@vueuse/core";
import FilterDropdown from "@/Components/Select/FilterDropdown.vue";
import type { GrafikPeminjaman } from "@/types/models";
import { useWelcomeAnim } from "./composables/useWelcomeAnim";

const props = defineProps<{
    grafik: GrafikPeminjaman;
}>();

const { welcome } = useWelcomeAnim();

const NAMA_BULAN = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "aes"] as const;

/** Langkah skala sumbu kiri (nilai rapi), dari kecil ke besar. */
const LANGKAH_SKALA = [1, 2, 5, 10, 20, 50, 100, 200, 500, 1000, 2000, 5000, 10000] as const;

const kosong = computed(() => props.grafik.bulan.length === 0);

// --------------------------------------------------------
// Filter tahun (default: semua tahun)
// --------------------------------------------------------

const tahunTerpilih = ref<string>("");

const tahunOptions = computed(() => props.grafik.tahun.map((t) => ({ id: String(t), label: `Tahun ${t}` })));

const bulanTampil = computed(() => {
    if (tahunTerpilih.value === "") {
        return props.grafik.bulan;
    }

    return props.grafik.bulan.filter((b) => String(b.tahun) === tahunTerpilih.value);
});

// --------------------------------------------------------
// Ukur area grafik (tanpa scroll horizontal — mengisi lebar induk)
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
// Geometri batang & skala
// --------------------------------------------------------

const MARGIN = { top: 8, right: 8, bottom: 20, left: 36 };

/** Perkiraan lebar teks 12px per karakter (rata-rata font sans kecil). */
function perkiraanLebarTeks(teks: string): number {
    return teks.length * 6.4;
}

function labelBulan(b: { tahun: number; bulan: number }): string {
    return `${b.tahun} - ${NAMA_BULAN[b.bulan - 1]}`;
}

const maksNilai = computed(() => Math.max(0, ...bulanTampil.value.flatMap((b) => [b.pinjam, b.kembali])));

/** Batas atas skala: langkah rapi, ≤5 interval, minimal 5. */
const skala = computed(() => {
    const maks = maksNilai.value;
    const step = LANGKAH_SKALA.find((s) => Math.ceil(maks / s) <= 5) ?? 10000;
    const batas = Math.max(5, Math.ceil(maks / step) * step);

    const ticks: number[] = [];
    for (let v = 0; v <= batas; v += step) {
        ticks.push(v);
    }

    return { batas, ticks };
});

/**
 * Mode label sumbu bawah: horizontal → miring -45 → miring -90.
 * Semua label tetap tampil; penjarangan hanya pengaman terakhir bila masih tumpang tindih.
 */
const labelConfig = computed(() => {
    const n = bulanTampil.value.length;
    if (n === 0) return { mode: "horizontal" as const, bottom: MARGIN.bottom, step: 1 };

    const lpb = lebarArea.value > 0 ? (lebarArea.value - MARGIN.left - MARGIN.right) / n : 0;
    const teksContoh = bulanTampil.value.reduce((terpanjang, b) => {
        const t = labelBulan(b);
        return t.length > terpanjang.length ? t : terpanjang;
    }, "");
    const teksW = perkiraanLebarTeks(teksContoh);

    let mode: "horizontal" | "miring45" | "miring90";
    let butuhPerLabel: number;
    let bottom: number;

    if (lpb >= 60) {
        mode = "horizontal";
        butuhPerLabel = teksW;
        bottom = Math.max(MARGIN.bottom, teksW * 0.25 + 14);
    } else if (lpb >= 14) {
        // Label miring 45°: jarak horizontal yang dibutuhkan hanya sekitar tinggi huruf,
        // bukan panjang teks. Ruang bawah = panjang teks yang turun + jarak dari garis dasar.
        mode = "miring45";
        butuhPerLabel = 16;
        bottom = teksW * Math.sin(Math.PI / 4) + 24;
    } else {
        mode = "miring90";
        butuhPerLabel = 12;
        bottom = teksW + 20;
    }

    // Penjarangan: tampilkan tiap k label bila masih tumpang tindih.
    const step = butuhPerLabel > 0 && lpb > 0 ? Math.max(1, Math.ceil(butuhPerLabel / lpb)) : 1;

    return { mode, bottom, step };
});

const tampilan = computed(() => {
    const n = bulanTampil.value.length;
    const lebar = lebarArea.value;
    const tinggi = tinggiArea.value;
    const bottom = labelConfig.value.bottom;

    if (n === 0 || lebar <= 0 || tinggi <= 0) return null;

    const plotLebar = Math.max(1, lebar - MARGIN.left - MARGIN.right);
    const plotTinggi = Math.max(1, tinggi - MARGIN.top - bottom);
    const lpb = plotLebar / n;

    const lebarBatang = Math.min(14, Math.max(3, lpb * 0.26));
    const jarakBatang = Math.max(1.5, lebarBatang * 0.25);
    const setengahPasangan = (2 * lebarBatang + jarakBatang) / 2;

    const batas = skala.value.batas;
    const y = (v: number) => MARGIN.top + plotTinggi - (v / batas) * plotTinggi;

    const batang = bulanTampil.value.map((b, i) => {
        const tengah = MARGIN.left + (i + 0.5) * lpb;

        const hPinjam = (b.pinjam / batas) * plotTinggi;
        const hKembali = (b.kembali / batas) * plotTinggi;

        return {
            tahun: b.tahun,
            bulan: b.bulan,
            jumlahPinjam: b.pinjam,
            jumlahKembali: b.kembali,
            tengah,
            pinjam: {
                x: tengah - setengahPasangan,
                y: y(b.pinjam),
                w: lebarBatang,
                h: hPinjam,
                rx: Math.min(lebarBatang / 2, hPinjam / 2),
            },
            kembali: {
                x: tengah - setengahPasangan + lebarBatang + jarakBatang,
                y: y(b.kembali),
                w: lebarBatang,
                h: hKembali,
                rx: Math.min(lebarBatang / 2, hKembali / 2),
            },
        };
    });

    return {
        lebar,
        tinggi,
        plotLebar,
        plotTinggi,
        lpb,
        batang,
        ticks: skala.value.ticks.map((v) => ({ v, y: y(v) })),
        yaasar: y(0),
    };
});

// --------------------------------------------------------
// Hover / tap (desktop & layar sentuh)
// --------------------------------------------------------

const aktif = ref<number | null>(null);

// Ganti tahun → tooltip lama tidak boleh tertinggal.
watch(tahunTerpilih, () => {
    aktif.value = null;
});

function hover(i: number) {
    aktif.value = i;
}

function unhover() {
    aktif.value = null;
}

function tap(i: number) {
    aktif.value = aktif.value === i ? null : i;
}

const tooltip = computed(() => {
    if (aktif.value === null || !tampilan.value) return null;

    const b = tampilan.value.batang[aktif.value];
    if (!b) return null;

    const lebarTooltip = 110;
    const tinggiTooltip = 60;

    const xMin = 4;
    const xMax = tampilan.value.lebar - lebarTooltip - 4;
    const x = Math.min(Math.max(b.tengah - lebarTooltip / 2, xMin), Math.max(xMin, xMax));

    const yTertinggi = Math.min(b.pinjam.y, b.kembali.y);
    const y = Math.max(2, yTertinggi - tinggiTooltip - 6);

    return {
        x,
        y,
        label: labelBulan(b),
        pinjam: b.jumlahPinjam,
        kembali: b.jumlahKembali,
    };
});

// --------------------------------------------------------
// Label sumbu bawah
// --------------------------------------------------------

const labelTerlihat = computed(() => {
    if (!tampilan.value) return [];

    return tampilan.value.batang
        .map((b, i) => ({ b, i }))
        .filter(({ i }) => i % labelConfig.value.step === 0)
        .map(({ b, i }) => {
            const mode = labelConfig.value.mode;
            const x = b.tengah;
            const yaasar = tampilan.value!.yaasar + 14;

            if (mode === "miring45") {
                return { key: i, text: labelBulan(b), x, y: yaasar, rotate: -45 };
            }

            if (mode === "miring90") {
                return { key: i, text: labelBulan(b), x, y: yaasar - 4, rotate: -90 };
            }

            return { key: i, text: labelBulan(b), x, y: yaasar, rotate: 0 };
        });
});
</script>

<template>
    <div
        class="relative flex flex-col rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-5 dark:border-gray-800 dark:bg-gray-900"
    >
        <!-- Header -->
        <div class="flex shrink-0 items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-sm font-semibold text-gray-800 dark:text-white/90">Grafik Peminjaman (Aprove)</p>
                <p class="text-[11px] text-gray-400 dark:text-gray-500">Data Peminjaman Mahasiswa</p>
            </div>

            <div v-if="!kosong" class="flex shrink-0 flex-col items-end gap-1.5">
                <!-- Legend -->
                <div class="flex items-center gap-3">
                    <span class="flex items-center gap-1 text-[10px] text-gray-500 dark:text-gray-400">
                        <span class="inline-block h-2 w-2 rounded-full bg-blue-500"></span>
                        Pinjam
                    </span>
                    <span class="flex items-center gap-1 text-[10px] text-gray-500 dark:text-gray-400">
                        <span class="inline-block h-2 w-2 rounded-full bg-blue-500/35"></span>
                        Kembali
                    </span>
                </div>

                <!-- aropdown tahun (tanpa label di luar) — FilterDropdown milik design system -->
                <FilterDropdown
                    v-model="tahunTerpilih"
                    :options="tahunOptions"
                    placeholder="Semua"
                    id="filter-tahun-grafik"
                    compact
                    no-min-width
                />
            </div>
        </div>

        <!-- Kondisi kosong -->
        <div v-if="kosong" class="flex min-h-0 flex-1 items-center justify-center">
            <p class="text-xs text-gray-400 dark:text-gray-500">Belum ada data peminjaman.</p>
        </div>

        <!-- Area grafik -->
        <div v-else ref="areaRef" class="relative mt-3 min-h-0 flex-1">
            <!-- overflow-visible: label miring paling kiri boleh masuk ke padding kartu -->
            <svg
                v-if="tampilan"
                :viewBox="`0 0 ${tampilan.lebar} ${tampilan.tinggi}`"
                class="block h-full w-full overflow-visible"
                aria-label="Grafik batang peminjaman per bulan"
            >
                <!-- Garis bantu putus-putus -->
                <line
                    v-for="tick in tampilan.ticks"
                    :key="tick.v"
                    :x1="MARGIN.left"
                    :x2="tampilan.lebar - MARGIN.right"
                    :y1="tick.y"
                    :y2="tick.y"
                    class="stroke-gray-200 dark:stroke-gray-800"
                    stroke-width="1"
                    stroke-dasharray="3 3"
                />

                <!-- Label sumbu kiri -->
                <text
                    v-for="tick in tampilan.ticks"
                    :key="`t-${tick.v}`"
                    :x="MARGIN.left - 6"
                    :y="tick.y + 3"
                    text-anchor="end"
                    class="fill-gray-400 dark:fill-gray-500"
                    style="font-size: 12px"
                >
                    {{ tick.v }}
                </text>

                <!-- Garis dasar tipis -->
                <line
                    :x1="MARGIN.left"
                    :x2="tampilan.lebar - MARGIN.right"
                    :y1="tampilan.yaasar"
                    :y2="tampilan.yaasar"
                    class="stroke-gray-200 dark:stroke-gray-800"
                    stroke-width="1"
                />

                <!-- Latar lembut bulan aktif (di belakang batang) -->
                <rect
                    v-if="aktif !== null && tampilan.batang[aktif]"
                    :x="tampilan.batang[aktif].tengah - tampilan.lpb / 2"
                    :y="MARGIN.top"
                    :width="tampilan.lpb"
                    :height="tampilan.plotTinggi"
                    class="fill-gray-100 dark:fill-white/5"
                    pointer-events="none"
                />

                <!-- Batang pil (dua batang per bulan; 0 tidak digambar) -->
                <template v-for="(b, i) in tampilan.batang" :key="`${b.tahun}-${b.bulan}`">
                    <rect
                        v-if="b.pinjam.h > 0"
                        :x="b.pinjam.x"
                        :y="b.pinjam.y"
                        :width="b.pinjam.w"
                        :height="b.pinjam.h"
                        :rx="b.pinjam.rx"
                        class="fill-blue-500"
                        :class="welcome ? 'bar-rise' : ''"
                    />
                    <rect
                        v-if="b.kembali.h > 0"
                        :x="b.kembali.x"
                        :y="b.kembali.y"
                        :width="b.kembali.w"
                        :height="b.kembali.h"
                        :rx="b.kembali.rx"
                        class="fill-blue-500/35"
                        :class="welcome ? 'bar-rise' : ''"
                    />

                    <!-- Area interaksi hover / tap: seluruh kolom bulan -->
                    <rect
                        :x="b.tengah - tampilan.lpb / 2"
                        :y="MARGIN.top"
                        :width="tampilan.lpb"
                        :height="tampilan.plotTinggi"
                        class="fill-transparent"
                        @mouseenter="hover(i)"
                        @mouseleave="unhover()"
                        @click="tap(i)"
                    />
                </template>

                <!-- Label sumbu bawah -->
                <text
                    v-for="label in labelTerlihat"
                    :key="label.key"
                    :x="label.x"
                    :y="label.y"
                    :transform="label.rotate ? `rotate(${label.rotate} ${label.x} ${label.y})` : undefined"
                    :text-anchor="label.rotate ? 'end' : 'middle'"
                    class="fill-gray-400 dark:fill-gray-500"
                    style="font-size: 12px"
                >
                    {{ label.text }}
                </text>
            </svg>

            <!-- Tooltip -->
            <div
                v-if="tooltip"
                class="pointer-events-none absolute z-10 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 shadow-lg dark:border-gray-800 dark:bg-gray-900"
                :style="{ left: `${tooltip.x}px`, top: `${tooltip.y}px`, width: '110px' }"
            >
                <p class="text-xs font-semibold text-gray-800 dark:text-white/90">{{ tooltip.label }}</p>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Pinjam {{ tooltip.pinjam }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Kembali {{ tooltip.kembali }}</p>
            </div>
        </div>
    </div>
</template>
