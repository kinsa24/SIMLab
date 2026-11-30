<script setup lang="ts">
import { Head, Link } from "@inertiajs/vue3";
import { CalendarDays, Eye, UserRound } from "lucide-vue-next";
import LandingLayout from "@/Layouts/LandingLayouts/index.vue";
import type {
    BeritaKategori,
    BeritaPublik,
    FooterPublik,
    PanduanPublik,
} from "@/types/informasiPublik";
import { formatTanggal, labelKategori } from "@/lib/tanggal";

const props = defineProps<{
    berita: {
        id: number;
        judul: string;
        slug: string;
        kategori: BeritaKategori;
        isi: string;
        url_sampul: string | null;
        tanggal_terbit: string | null;
        pengunggah: { nama: string; role: string } | null;
        dilihat: number;
    };
    terkait: BeritaPublik[];
    panduan: PanduanPublik[];
    footer: FooterPublik;
}>();

const RASIO_FOTO = "1440 / 1801";

const CHIP: Record<string, string> = {
    berita: "bg-blue-100 text-blue-700",
    informasi: "bg-amber-100 text-amber-700",
};
const chip = (k: string) => CHIP[k] ?? "bg-slate-100 text-slate-600";
</script>

<template>
    <Head :title="props.berita.judul" />

    <LandingLayout :panduan="panduan" :footer="footer">
        <div class="mx-auto max-w-6xl px-6 pt-8 pb-0">
            <div class="flex flex-col gap-6 lg:flex-row lg:items-start lg:gap-4">
                <article class="w-full min-w-0 rounded-lg border border-slate-200 bg-white p-5 sm:p-6 lg:max-w-3xl lg:flex-none">
                    <h1 class="text-[3xl] leading-tight font-bold text-slate-900 text-[24px]">
                        {{ props.berita.judul }}
                    </h1>

                    <!-- Foto mengikuti lebar teks di bawahnya (selebar kolom artikel) -->
                    <img
                        v-if="props.berita.url_sampul"
                        :src="props.berita.url_sampul"
                        :alt="`Gambar sampul ${props.berita.judul}`"
                        class="mt-8 h-auto w-full rounded-lg"
                    >

                    <!-- Isi berita textarea: dirender sebagai teks (auto-escape Vue) -->
                    <div class="mt-8 whitespace-pre-line text-sm leading-snug text-slate-800">
                        {{ props.berita.isi }}
                    </div>

                    <!-- Meta: pengunggah, tanggal unggah, jumlah dilihat (menurun, kotak mengikuti isi) -->
                    <div class="mt-8 inline-flex flex-col items-start gap-1 rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-xs text-slate-500">
                        <span v-if="props.berita.pengunggah" class="inline-flex items-center gap-1.5">
                            <UserRound class="size-4 shrink-0" aria-hidden="true" />
                            Diunggah {{ props.berita.pengunggah.nama }} ({{ props.berita.pengunggah.role }})
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <CalendarDays class="size-4 shrink-0" aria-hidden="true" />
                            {{ formatTanggal(props.berita.tanggal_terbit) }}
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <Eye class="size-4 shrink-0" aria-hidden="true" />
                            {{ props.berita.dilihat.toLocaleString("id-ID") }} kali dilihat
                        </span>
                    </div>
                </article>

                <!-- Kanan: berita lainnya -->
                <aside
                    v-if="terkait.length > 0"
                    class="w-full min-w-0 lg:flex-1"
                >
                    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
                        <!-- Judul di dalam kotak; garis pemisah dengan daftar berita di bawahnya -->
                        <h2 class="border-b border-slate-200 px-3 py-3 text-[16px] font-bold text-slate-900">
                            Berita & Informasi lainnya
                        </h2>

                        <div class="divide-y divide-slate-100">
                            <Link
                                v-for="item in terkait"
                                :key="item.id"
                                :href="`/berita/${item.slug}`"
                                class="group flex items-start gap-3 p-3 transition-colors hover:bg-slate-50"
                            >
                                <div
                                    class="relative block w-20 flex-none overflow-hidden rounded-md bg-slate-100"
                                    :style="{ aspectRatio: RASIO_FOTO }"
                                >
                                    <img
                                        v-if="item.url_sampul"
                                        :src="item.url_sampul"
                                        :alt="`Gambar sampul ${item.judul}`"
                                        loading="lazy"
                                        class="absolute inset-0 h-full w-full object-cover"
                                    >
                                    <img
                                        v-else
                                        src="#"
                                        alt=""
                                        class="absolute left-1/2 top-1/2 h-8 w-auto -translate-x-1/2 -translate-y-1/2 opacity-80"
                                    >
                                </div>

                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                        <span
                                            class="rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                            :class="chip(item.kategori)"
                                        >
                                            {{ labelKategori(item.kategori) }}
                                        </span>
                                        <span class="whitespace-nowrap text-[11px] text-slate-400">
                                            {{ formatTanggal(item.tanggal_terbit) }}
                                        </span>
                                    </div>

                                    <h3 class="mt-1.1 line-clamp-3 text-[12px] font-semibold text-slate-900 group-hover:text-blue-700">
                                        {{ item.judul }}
                                    </h3>
                                </div>
                            </Link>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </LandingLayout>
</template>
