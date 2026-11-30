<script setup lang="ts">
import { computed } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import { ChevronRight, Facebook, Globe, Instagram, Mail, MapPin, Phone, Youtube } from "lucide-vue-next";
import LogoSimLab from "@/Components/Icons/LogoSimLab.vue";
import type { FooterPublik } from "@/types/informasiPublik";

const props = withDefaults(
    defineProps<{
        /** Informasi footer statis yang digunakan pada halaman publik. */
        footer?: FooterPublik | null;
    }>(),
    {
        footer: null,
    },
);

const page = usePage();

const menempelKonten = computed(() => String(page.url ?? "").split("?")[0] === "/");

const tahun = new Date().getFullYear();

/** Menu cepat memakai section/halaman yang benar-benar tersedia. */
const navigasiCepat = [
    { label: "Beranda", href: "/#beranda" },
    { label: "Tentang", href: "/#tentang" },
    { label: "Struktur Organisasi", href: "/#struktur-organisasi" },
    { label: "Laboratorium", href: "/#laboratorium" },
    { label: "Layanan", href: "/#layanan" },
    { label: "Berita dan Pengumuman", href: "/berita" },
    { label: "Registrasi Akun", href: "/register" },
    { label: "Login", href: "/login" },
];

const tanpaProtokol = (url: string | null | undefined) => (url ?? "").replace(/^https?:\/\//i, "").replace(/\/$/, "");

const tautanAlamat = computed(() => {
    const alamat = props.footer?.alamat;

    return alamat ? `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(alamat)}` : null;
});

const tautanTelepon = computed(() => {
    const nomor = props.footer?.telepon;

    return nomor ? `tel:${nomor.replace(/[^\d+]/g, "")}` : null;
});

/** URL embed dari admin; hanya terima http(s) dan rapikan entitas HTML. */
const petaSrc = computed(() => {
    const maps = props.footer?.maps?.replace(/&amp;/g, "&").trim();

    return maps && /^https?:\/\//i.test(maps) ? maps : null;
});

const kontak = computed(() =>
    [
        {
            kunci: "alamat",
            label: "Lokasi",
            nilai: props.footer?.alamat ?? null,
            teks: null as string | null,
            href: tautanAlamat.value,
            ikon: MapPin,
            eksternal: true,
        },
        {
            kunci: "telepon",
            label: "Telepon",
            nilai: props.footer?.telepon ?? null,
            teks: null as string | null,
            href: tautanTelepon.value,
            ikon: Phone,
            eksternal: false,
        },
        {
            kunci: "email",
            label: "Email",
            nilai: props.footer?.kontak ?? null,
            teks: null as string | null,
            href: props.footer?.kontak ? `mailto:${props.footer.kontak}` : null,
            ikon: Mail,
            eksternal: false,
        },
        {
            kunci: "website",
            label: "Website",
            nilai: props.footer?.website ?? null,
            teks: tanpaProtokol(props.footer?.website),
            href: props.footer?.website ?? null,
            ikon: Globe,
            eksternal: true,
        },
    ].filter((item) => Boolean(item.nilai)),
);

const sosial = computed(() =>
    [
        { label: "Instagram", href: props.footer?.instagram ?? null, ikon: Instagram },
        { label: "Facebook", href: props.footer?.facebook ?? null, ikon: Facebook },
        { label: "YouTube", href: props.footer?.youtube ?? null, ikon: Youtube },
        { label: "Website JTIK UNM", href: props.footer?.link_jtik ?? null, ikon: Globe },
    ].filter((item) => Boolean(item.href)),
);

const tautanInstitusi = computed(() =>
    [
        { label: "JTIK", href: props.footer?.link_jtik ?? null },
        { label: "Fakultas Teknik", href: props.footer?.link_ft ?? null },
        { label: "UNM", href: props.footer?.link_unm ?? null },
    ].filter((tautan) => Boolean(tautan.href)),
);
</script>

<template>
    <footer class="relative overflow-hidden bg-slate-950 pb-8 pt-12 text-slate-400 sm:pt-14" :class="menempelKonten ? '' : 'mt-6'">
        <!-- Aksen dekoratif -->
        <div class="pointer-events-none absolute -top-24 left-1/4 h-72 w-72 rounded-full bg-blue-600/10 blur-3xl" aria-hidden="true" />
        <div class="pointer-events-none absolute -bottom-32 right-0 h-80 w-80 rounded-full bg-teal-500/10 blur-3xl" aria-hidden="true" />

        <div class="relative mx-auto max-w-7xl px-5 sm:px-6">
            <!--
                Mobile (< md)   : 1 kolom, judul tidak memakai tinggi tetap agar tidak ada ruang kosong.
                Tablet (md)     : 2 kolom, judul setinggi h-11 (sama dengan logo) supaya sejajar antar kolom.
                Desktop (xl)    : 4 kolom.
            -->
            <div class="grid gap-x-10 gap-y-10 md:grid-cols-2 md:gap-y-12 xl:grid-cols-[1.6fr_1.35fr_1fr_1.15fr]">
                <!-- Brand -->
                <div>
                    <div class="flex h-11 items-center">
                        <Link href="/" class="inline-flex items-center" aria-label="SIM Lab - Beranda">
                            <LogoSimLab variant="dark" class="h-11 w-auto" />
                        </Link>
                    </div>

                    <div v-if="footer?.subjudul || footer?.deskripsi" class="mt-4 max-w-md space-y-2 md:mt-5 md:max-w-sm">
                        <p v-if="footer?.subjudul" class="text-sm leading-snug break-words whitespace-pre-line">
                            {{ footer.subjudul }}
                        </p>
                        <p v-if="footer?.deskripsi" class="text-sm leading-relaxed break-words whitespace-pre-line">
                            {{ footer.deskripsi }}
                        </p>
                    </div>

                    <div v-if="sosial.length > 0" class="mt-6">
                        <h3 class="text-xs font-semibold tracking-wide text-white uppercase">Media Sosial Resmi</h3>
                        <ul class="mt-3 flex flex-wrap items-center gap-2.5">
                            <li v-for="item in sosial" :key="item.label">
                                <a
                                    :href="item.href ?? '#'"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    :aria-label="item.label"
                                    :title="item.label"
                                    class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-white/10 text-slate-300 transition-colors hover:bg-white/20 hover:text-white md:h-9 md:w-9"
                                >
                                    <component :is="item.ikon" class="h-4 w-4" />
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Kontak & Lokasi -->
                <div v-if="kontak.length > 0">
                    <div class="flex items-center md:h-11">
                        <h3 class="text-sm font-semibold tracking-wide text-white">Kontak &amp; Lokasi</h3>
                    </div>

                    <!--
                        Ikon h-7 (28px). Teks memakai leading-5 (20px) + pt-1 (4px),
                        sehingga titik tengah baris pertama teks tepat sejajar dengan titik tengah ikon.
                        Pada alamat yang panjang, ikon tetap sejajar dengan baris pertama.
                    -->
                    <ul class="mt-4 space-y-4 text-sm md:mt-5">
                        <li v-for="item in kontak" :key="item.kunci" class="flex items-start gap-3">
                            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-white/10 text-teal-300">
                                <component :is="item.ikon" class="h-3.5 w-3.5" />
                            </span>
                            <a
                                v-if="item.href"
                                :href="item.href"
                                :target="item.eksternal ? '_blank' : undefined"
                                :rel="item.eksternal ? 'noopener noreferrer' : undefined"
                                class="min-w-0 pt-1 leading-5 break-words transition-colors hover:text-white"
                            >
                                {{ item.teks ?? item.nilai }}
                            </a>
                            <span v-else class="min-w-0 pt-1 leading-5 break-words">{{ item.nilai }}</span>
                        </li>
                    </ul>
                </div>

                <!-- Navigasi Cepat -->
                <div>
                    <div class="flex items-center md:h-11">
                        <h3 class="text-sm font-semibold tracking-wide text-white">Navigasi Cepat</h3>
                    </div>

                    <!--
                        Mobile : baris selebar kolom, tinggi sentuh lebih besar (py-2.5) dan garis pemisah tipis.
                        md ke atas: kembali ringkas (py-1, tinggi 28px) agar ritmenya sama dengan ikon kontak.
                    -->
                    <ul class="mt-3 max-w-md divide-y divide-white/5 text-sm md:mt-5 md:max-w-[15rem] md:divide-y-0">
                        <li v-for="item in navigasiCepat" :key="item.href">
                            <Link
                                :href="item.href"
                                class="group flex items-center justify-between gap-3 py-2.5 leading-5 transition-colors hover:text-orange-400 md:py-1"
                            >
                                <span>{{ item.label }}</span>
                                <ChevronRight
                                    class="h-4 w-4 shrink-0 text-slate-600 transition-all duration-200 group-hover:translate-x-0.5 group-hover:text-orange-400"
                                    aria-hidden="true"
                                />
                            </Link>
                        </li>
                    </ul>
                </div>

                <!-- Peta -->
                <div>
                    <div class="flex items-center md:h-11">
                        <h3 class="text-sm font-semibold tracking-wide text-white">Peta Kampus JTIK</h3>
                    </div>

                    <!--
                        Rasio 4:3. Di bawah md lebarnya dibatasi (max-w-md) supaya di layar
                        sedang (mis. tablet portrait) peta tidak menjadi terlalu besar.
                        Ubah aspect-[4/3] menjadi aspect-square untuk bentuk persegi,
                        atau rounded-md menjadi rounded-lg / rounded-sm untuk mengatur sudut.
                    -->
                    <div
                        v-if="petaSrc"
                        class="mt-4 aspect-[4/3] w-full max-w-md overflow-hidden rounded-md border border-white/10 md:mt-5 md:max-w-none"
                    >
                        <iframe
                            :src="petaSrc"
                            title="Peta lokasi SIM Lab"
                            class="h-full w-full"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            allowfullscreen
                        />
                    </div>
                    <div
                        v-else
                        class="mt-4 flex aspect-[4/3] w-full max-w-md flex-col items-center justify-center gap-2 rounded-md border border-dashed border-white/15 text-xs text-slate-500 md:mt-5 md:max-w-none"
                    >
                        <MapPin class="h-5 w-5" />
                        Peta belum diatur
                    </div>
                </div>
            </div>

            <!-- Bar bawah: rata tengah di mobile, dua sisi di layar lebih lebar -->
            <div
                class="mt-10 flex flex-col items-center gap-4 border-t border-white/10 pt-6 text-center text-xs text-slate-500 sm:mt-12 sm:flex-row sm:items-center sm:justify-between sm:gap-3 sm:text-left"
            >
                <p class="leading-relaxed">
                    © {{ tahun }} SIM Lab JTIK. All rights reserved<span class="hidden sm:inline"> | </span><br class="sm:hidden" />Sistem
                    Informasi Manajemen Laboratorium
                </p>
                <ul v-if="tautanInstitusi.length > 0" class="flex flex-wrap items-center justify-center gap-x-4 gap-y-2 sm:justify-end">
                    <li v-for="tautan in tautanInstitusi" :key="tautan.label">
                        <a :href="tautan.href ?? '#'" target="_blank" rel="noopener noreferrer" class="transition-colors hover:text-white">
                            {{ tautan.label }}
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </footer>
</template>
