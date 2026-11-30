<script setup lang="ts">
import { computed, ref } from "vue";
import { Head, Link } from "@inertiajs/vue3";
import LandingLayout from "@/Layouts/LandingLayouts/index.vue";
import type { BeritaKategori, BeritaPublik, FilterAktifBerita, FooterPublik, PanduanPublik } from "@/types/informasiPublik";
import { formatTanggal, labelKategori } from "@/lib/tanggal";

const props = defineProps<{
    beritas: BeritaPublik[];
    filterAktif: FilterAktifBerita;
    totalTerbit: number;
    panduan: PanduanPublik[];
    footer: FooterPublik;
}>();

const RASIO_FOTO = "1440 / 1801";

/** Jumlah kartu per halaman; pagination dihitung di browser. */
const PER_HALAMAN = 6;

const KATEGORI: { nilai: "" | BeritaKategori; label: string }[] = [
    { nilai: "", label: "Semua" },
    { nilai: "berita", label: "Berita" },
    { nilai: "informasi", label: "Informasi" },
];

const CHIP: Record<string, string> = {
    berita: "bg-blue-100 text-blue-700",
    informasi: "bg-amber-100 text-amber-700",
};
const chip = (k: string) => CHIP[k] ?? "bg-slate-100 text-slate-600";

// ── Filter di browser: instan, tanpa request/reload ──
// Nilai awal diambil dari URL agar bookmark/refresh (?q=&kategori=&page=) tetap jalan.
const parameterAwal = new URLSearchParams(window.location.search);

const q = ref(props.filterAktif.q);
const qAktif = ref(props.filterAktif.q);
const kategoriAktif = ref<"" | BeritaKategori>(props.filterAktif.kategori as "" | BeritaKategori);
const halaman = ref(Math.max(1, Number(parameterAwal.get("page")) || 1));

const tersaring = computed(() => {
    const kata = qAktif.value.trim().toLowerCase();

    return props.beritas.filter((item) => {
        const cocokKategori = kategoriAktif.value === "" || item.kategori === kategoriAktif.value;
        const cocokJudul = kata === "" || item.judul.toLowerCase().includes(kata);

        return cocokKategori && cocokJudul;
    });
});

const totalHalaman = computed(() => Math.max(1, Math.ceil(tersaring.value.length / PER_HALAMAN)));
const halamanAktif = computed(() => Math.min(halaman.value, totalHalaman.value));
const tampil = computed(() =>
    tersaring.value.slice((halamanAktif.value - 1) * PER_HALAMAN, halamanAktif.value * PER_HALAMAN),
);

/** Sinkronkan URL tanpa request; replace agar tidak menambah riwayat. */
function sinkronUrl(): void {
    const params = new URLSearchParams();

    if (qAktif.value.trim() !== "") params.set("q", qAktif.value.trim());
    if (kategoriAktif.value !== "") params.set("kategori", kategoriAktif.value);
    if (halamanAktif.value > 1) params.set("page", String(halamanAktif.value));

    const query = params.toString();
    window.history.replaceState(window.history.state, "", query ? `/berita?${query}` : "/berita");
}

function cari(): void {
    qAktif.value = q.value;
    halaman.value = 1;
    sinkronUrl();
}

function pilihKategori(kategori: "" | BeritaKategori): void {
    kategoriAktif.value = kategori;
    halaman.value = 1;
    sinkronUrl();
}

function keHalaman(n: number): void {
    const target = Math.min(Math.max(1, n), totalHalaman.value);

    if (target === halamanAktif.value) {
        return;
    }

    halaman.value = target;
    sinkronUrl();
}
</script>

<template>
    <Head title="Berita &amp; Informasi" />

    <LandingLayout :panduan="panduan" :footer="footer">
        <div class="mx-auto max-w-6xl px-6 py-12">
            <h1 class="text-3xl font-bold text-slate-900">Berita &amp; Informasi</h1>
            <p class="mt-2 text-sm text-slate-600">{{ totalTerbit }} berita telah terbit.</p>

            <!-- Pencarian + filter kategori -->
            <div class="mt-8 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <form class="flex w-full max-w-md gap-2" @submit.prevent="cari">
                    <input
                        v-model="q"
                        type="search"
                        placeholder="Cari judul berita..."
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
                    />
                    <button type="submit" class="rounded-lg bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] px-4 py-2 text-sm font-semibold text-white transition hover:brightness-110">
                        Cari
                    </button>
                </form>

                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="k in KATEGORI"
                        :key="k.nilai"
                        type="button"
                        class="rounded-full border px-4 py-1.5 text-sm transition"
                        :class="
                            kategoriAktif === k.nilai
                                ? 'border-transparent bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] font-semibold text-white hover:brightness-110'
                                : 'border-slate-300 text-slate-600 hover:bg-white'
                        "
                        @click="pilihKategori(k.nilai)"
                    >
                        {{ k.label }}
                    </button>
                </div>
            </div>

            <p
                v-if="tersaring.length === 0"
                class="mt-12 rounded-lg border border-dashed border-slate-300 py-12 text-center text-sm text-slate-500"
            >
                Belum ada informasi.
            </p>

            <div v-else class="mt-10 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                <Link
                    v-for="item in tampil"
                    :key="item.id"
                    :href="`/berita/${item.slug}`"
                    class="group flex flex-col overflow-hidden rounded-lg border border-slate-200 bg-white transition-shadow hover:shadow-md"
                >
                    <div class="relative block w-full flex-none overflow-hidden bg-slate-100" :style="{ aspectRatio: RASIO_FOTO }">
                        <img
                            v-if="item.url_sampul"
                            :src="item.url_sampul"
                            :alt="`Gambar sampul ${item.judul}`"
                            loading="lazy"
                            class="absolute inset-0 h-full w-full object-cover"
                        />
                        <img
                            v-else
                            src="#"
                            alt=""
                            class="absolute left-1/2 top-1/2 h-14 w-auto -translate-x-1/2 -translate-y-1/2 opacity-80"
                        />
                    </div>

                    <div class="p-3">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                            <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold" :class="chip(item.kategori)">
                                {{ labelKategori(item.kategori) }}
                            </span>
                            <span class="whitespace-nowrap text-[11px] text-slate-400">
                                {{ formatTanggal(item.tanggal_terbit) }}
                            </span>
                        </div>

                        <h2 class="mt-2 line-clamp-3 text-sm font-semibold leading-5 text-slate-900 group-hover:text-blue-700">
                            {{ item.judul }}
                        </h2>
                    </div>
                </Link>
            </div>

            <!-- Pagination -->
            <nav v-if="totalHalaman > 1" class="mt-10 flex items-center justify-center gap-1" aria-label="Paginasi berita">
                <button
                    type="button"
                    class="rounded-lg px-3 py-1.5 text-sm disabled:opacity-40"
                    :disabled="halamanAktif <= 1"
                    @click="keHalaman(halamanAktif - 1)"
                >
                    ‹ Prev
                </button>
                <button
                    v-for="n in totalHalaman"
                    :key="n"
                    type="button"
                    class="rounded-lg px-3 py-1.5 text-sm"
                    :class="n === halamanAktif ? 'bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] font-semibold text-white' : 'text-slate-600 hover:bg-white'"
                    @click="keHalaman(n)"
                >
                    {{ n }}
                </button>
                <button
                    type="button"
                    class="rounded-lg px-3 py-1.5 text-sm disabled:opacity-40"
                    :disabled="halamanAktif >= totalHalaman"
                    @click="keHalaman(halamanAktif + 1)"
                >
                    Next ›
                </button>
            </nav>
        </div>
    </LandingLayout>
</template>
