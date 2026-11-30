<script setup lang="ts">
import type { PengaturanMap } from "@/types/informasiPublik";

const props = defineProps<{
    pengaturan: PengaturanMap;
}>();

interface Layanan {
    judul: string;
    kunci: string;
    ikon: string;
}

const LAYANAN: Layanan[] = [
    {
        judul: "Peminjaman Barang",
        kunci: "layanan_peminjaman",
        ikon: "M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12a2.25 2.25 0 0 1-2.247 2.492H5.378a2.25 2.25 0 0 1-2.247-2.492l1.263-12a2.25 2.25 0 0 1 2.247-2.008h9.758a2.25 2.25 0 0 1 2.247 2.008Z",
    },
    {
        judul: "Pengembalian",
        kunci: "layanan_pengembalian",
        ikon: "m7.848 8.25 1.536.887M7.848 8.25a3 3 0 1 1-5.196-3 3 3 0 0 1 5.196 3Zm1.536.887a2.165 2.165 0 0 1 1.083 1.839c.005.351.054.695.14 1.024M9.384 9.137l2.077 1.199M14.855 13.25l-1.536-.887m1.536.887a3 3 0 1 1 5.196 3 3 3 0 0 1-5.196-3Zm-1.536-.887a2.165 2.165 0 0 0-1.083 1.839c-.002.064-.005.129-.009.192",
    },
    {
        judul: "Surat Bebas Lab",
        kunci: "layanan_bebas_lab",
        ikon: "M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192-1.08-.092-2.163-.168-3.24-.208-1.077-.04-2.156-.04-3.234 0-1.084.04-2.16.116-3.24.208-1.13.094-1.976 1.057-1.976 2.192V17.25A2.25 2.25 0 0 0 6 19.5h.75",
    },
];
</script>

<template>
    <section id="layanan" class="landing-section landing-section-min bg-white py-16">
        <div class="mx-auto max-w-6xl px-6">
            <h2 class="text-2xl font-bold text-slate-900 sm:text-3xl">
                Layanan
            </h2>
            <span class="mt-2 block h-1 w-12 rounded-full bg-blue-600" aria-hidden="true"></span>
            <p class="mt-2 text-sm text-slate-600">
                Layanan yang dikelola melalui SIM Lab.
            </p>

            <div class="mt-10 grid gap-6 md:grid-cols-3">
                <article
                    v-for="layanan in LAYANAN"
                    :key="layanan.judul"
                    class="rounded-lg border border-slate-200 bg-white p-6 transition-shadow hover:shadow-md"
                >
                    <span class="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-blue-100 text-blue-700">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" :d="layanan.ikon" />
                        </svg>
                    </span>

                    <h3 class="mt-4 text-lg font-semibold text-slate-900">
                        {{ layanan.judul }}
                    </h3>

                    <p class="mt-2 text-sm leading-relaxed text-slate-600">
                        {{ props.pengaturan[layanan.kunci] ?? "" }}
                    </p>
                </article>
            </div>
        </div>
    </section>
</template>
