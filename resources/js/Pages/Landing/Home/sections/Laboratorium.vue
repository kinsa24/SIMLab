<script setup lang="ts">
import { computed } from "vue";
import type { LabPublik } from "@/types/informasiPublik";

const props = defineProps<{
    items: LabPublik[];
}>();

const subjudul = computed(() =>
    props.items.length > 0
        ? `${props.items.length} laboratorium di bawah Jurusan Teknik Informatika dan Komputer UNM.`
        : "Laboratorium di bawah Jurusan Teknik Informatika dan Komputer UNM.",
);

// Warna latar area gambar bergiliran agar kartu tetap variatif tanpa kolom warna di database.
const PALET = [
    { area: "bg-blue-100", garis: "border-blue-400" },
    { area: "bg-emerald-100", garis: "border-emerald-400" },
    { area: "bg-amber-100", garis: "border-amber-400" },
    { area: "bg-violet-100", garis: "border-violet-400" },
    { area: "bg-rose-100", garis: "border-rose-400" },
];

const palet = (index: number) => PALET[index % PALET.length]!;

// Badge cukup nama tanpa awalan "Laboratorium ".
const label = (nama: string) => nama.replace(/^laboratorium\s+/i, "").trim() || nama;
</script>

<template>
    <section id="laboratorium" class="landing-section landing-section-min py-16">
        <div class="mx-auto max-w-6xl px-6">
            <!-- Header -->
            <div class="max-w-2xl">
                <h2 class="text-2xl font-bold text-slate-900 sm:text-3xl">Laboratorium</h2>
                <span class="mt-2 block h-1 w-12 rounded-full bg-blue-600" aria-hidden="true"></span>
                <p class="mt-2 text-sm leading-relaxed text-slate-600">
                    {{ subjudul }}
                </p>
            </div>

            <!-- Kosong -->
            <p
                v-if="items.length === 0"
                class="mt-10 rounded-lg border border-dashed border-slate-300 py-10 text-center text-sm text-slate-500"
            >
                Belum ada data laboratorium.
            </p>

            <!-- 3 kartu per baris di desktop, 2 di tablet, 1 di ponsel; sisa baris otomatis di tengah -->
            <div v-else class="mt-10 flex flex-wrap items-start justify-center gap-6">
                <article
                    v-for="(lab, index) in items"
                    :key="lab.id"
                    class="flex w-full max-w-sm flex-col overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm sm:w-[calc(50%-0.75rem)] lg:w-[calc(33.333%-1rem)]"
                >
                    <!-- Area gambar dikunci rasio 3:2 agar ukuran kartu selalu sama, apa pun bentuk fotonya -->
                    <div class="relative aspect-[3/2] w-full overflow-hidden" :class="palet(index).area">
                        <img
                            v-if="lab.url_foto"
                            :src="lab.url_foto"
                            :alt="`Foto ${lab.nama_lab}`"
                            loading="lazy"
                            decoding="async"
                            class="absolute inset-0 h-full w-full object-contain"
                        />

                        <div v-else class="flex h-full w-full items-center justify-center">
                            <span class="h-10 w-8 rounded-sm border-2" :class="palet(index).garis" aria-hidden="true"></span>
                        </div>

                        <span
                            class="absolute top-2 left-2 z-10 inline-flex max-w-[calc(100%-1rem)] truncate rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-semibold text-green-800"
                        >
                            {{ label(lab.nama_lab) }}
                        </span>
                    </div>

                    <div class="flex flex-1 flex-col p-4">
                        <h3 class="text-base font-semibold text-slate-900">
                            <!-- {{ lab.nama_lab }} -->
                        </h3>

                        <p v-if="lab.deskripsi" class="mt-2 line-clamp-4 text-sm leading-6 text-slate-600">
                            {{ lab.deskripsi }}
                        </p>
                    </div>
                </article>
            </div>
        </div>
    </section>
</template>
