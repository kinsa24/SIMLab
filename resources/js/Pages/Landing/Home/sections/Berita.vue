<script setup lang="ts">
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import type { BeritaPublik } from "@/types/informasiPublik";
import { formatTanggal, labelKategori } from "@/lib/tanggal";

const props = defineProps<{
    items: BeritaPublik[];
}>();

// Jumlah baris list yang tampil di kotak kanan. Sisanya jadi tanda "+N".
const MAKS_DAFTAR = 4;

const utama = computed(() => props.items[0] ?? null);
const lainnya = computed(() => props.items.slice(1));
const daftarTampil = computed(() => lainnya.value.slice(0, MAKS_DAFTAR));
const sisa = computed(() => Math.max(0, lainnya.value.length - MAKS_DAFTAR));
const adaDaftar = computed(() => lainnya.value.length > 0);

const CHIP: Record<string, string> = {
    berita: "bg-blue-100 text-blue-700",
    informasi: "bg-amber-100 text-amber-700",
};
const chip = (k: string) => CHIP[k] ?? "bg-slate-100 text-slate-600";
</script>

<template>
    <section id="berita" class="landing-section landing-section-min bg-white py-16">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900 sm:text-3xl">Berita &amp; Informasi</h2>
                    <span class="mt-2 block h-1 w-12 rounded-full bg-blue-600" aria-hidden="true"></span>
                    <p class="mt-2 text-sm text-slate-600">Berita dan informasi terbaru dari jurusan.</p>
                </div>

                <Link
                    href="/berita"
                    class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition-colors hover:bg-white"
                >
                    Lihat semua
                </Link>
            </div>

            <p
                v-if="items.length === 0 || !utama"
                class="mt-10 rounded-lg border border-dashed border-slate-300 py-10 text-center text-sm text-slate-500"
            >
                Belum ada informasi.
            </p>

            <div v-else class="mt-10 grid gap-8" :class="adaDaftar ? 'lg:grid-cols-5' : ''">
                <article class="min-w-0" :class="adaDaftar ? 'lg:col-span-3' : 'mx-auto w-full max-w-3xl'">
                    <Link
                        :href="`/berita/${utama.slug}`"
                        class="relative block aspect-video w-full overflow-hidden rounded-lg border border-slate-200 bg-slate-100"
                    >
                        <img
                            v-if="utama.url_sampul"
                            :src="utama.url_sampul"
                            :alt="`Gambar sampul ${utama.judul}`"
                            fetchpriority="high"
                            class="absolute inset-0 h-full w-full object-cover object-center"
                        />
                        <img
                            v-else
                            src="#"
                            alt=""
                            class="absolute left-1/2 top-1/2 h-16 w-auto -translate-x-1/2 -translate-y-1/2 opacity-80"
                        />
                    </Link>

                    <div class="mt-4 flex flex-wrap items-center gap-x-2 gap-y-1">
                        <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold" :class="chip(utama.kategori)">
                            {{ labelKategori(utama.kategori) }}
                        </span>
                        <span class="whitespace-nowrap text-xs font-semibold tracking-wide text-slate-400 uppercase">
                            {{ formatTanggal(utama.tanggal_terbit) }}
                        </span>
                    </div>

                    <h3 class="mt-2 line-clamp-3 text-lg leading-7 font-bold text-slate-900 sm:text-xl">
                        <Link :href="`/berita/${utama.slug}`" class="hover:text-blue-700">
                            {{ utama.judul }}
                        </Link>
                    </h3>
                </article>

                <div v-if="adaDaftar" class="relative min-w-0 lg:col-span-2">
                    <div class="flex flex-col overflow-hidden rounded-lg border border-slate-200 bg-white lg:absolute lg:inset-0">
                        <div class="shrink-0 border-b border-slate-200 bg-slate-50 px-4 py-3">
                            <h3 class="text-sm font-bold text-slate-900">Berita Lainnya</h3>
                        </div>

                        <ul class="min-h-0 flex-1 divide-y divide-slate-100 overflow-hidden">
                            <li v-for="item in daftarTampil" :key="item.id">
                                <Link :href="`/berita/${item.slug}`" class="group block px-4 py-3 transition-colors hover:bg-slate-50">
                                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                        <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold" :class="chip(item.kategori)">
                                            {{ labelKategori(item.kategori) }}
                                        </span>
                                        <span class="whitespace-nowrap text-[11px] font-semibold tracking-wide text-slate-400 uppercase">
                                            {{ formatTanggal(item.tanggal_terbit) }}
                                        </span>
                                    </div>

                                    <p class="mt-1.5 line-clamp-2 text-sm leading-5 font-semibold text-slate-900 group-hover:text-blue-700">
                                        {{ item.judul }}
                                    </p>
                                </Link>
                            </li>
                        </ul>

                        <Link
                            v-if="sisa > 0"
                            href="/berita"
                            class="shrink-0 border-t border-slate-200 bg-slate-50 px-4 py-2.5 text-center text-xs font-semibold text-blue-700 transition-colors hover:bg-slate-100"
                        >
                            +{{ sisa }} berita lainnya
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
