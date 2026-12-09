<script setup lang="ts">
import { computed, type Component } from "vue";
import { Link } from "@inertiajs/vue3";
import { cn } from "@/lib/utils";
import { icons } from "@/Components/Icons";
import { menuGroups } from "@/config/Navigation/menuAdmin";
import { userMenuGroups } from "@/config/Navigation/menuUser";

const props = withDefaults(
    defineProps<{
        /**
         * Label jalur halaman, dipisah `>` (contoh: "Master Data > Barang").
         * Hanya dirender jika ada minimal 2 tingkat.
         */
        breadcrumb?: string;
        title: string;
        subtitle?: string;
        /** Ikon opsional di kiri breadcrumb. Default: tanpa ikon. */
        icon?: Component | null;
        /**
         * href untuk segmen breadcrumb sebelum terakhir, supaya bisa diklik kembali.
         * Kosong = segmen induk tetap teks biasa.
         */
        parentHref?: string;
        /**
         * href per segmen breadcrumb (indeks mengikuti urutan segmen). Bila diisi,
         * menimpa `parentHref` untuk segmen tersebut. `null` = teks biasa.
         */
        breadcrumbLinks?: (string | null)[];
        /**
         * full: tinggi besar, untuk halaman detail yang punya kartu ringkasan menimpa banner.
         * compact: tinggi ringkas, untuk halaman daftar tanpa kartu ringkasan.
         */
        variant?: "full" | "compact";
        /** Override kelas font ukuran judul (mis. "text-[28px] sm:text-[32px]"). */
        titleClass?: string;
        /** Override kelas subtitle (mis. "mt-1" untuk merapatkan ke judul). */
        subtitleClass?: string;
        /**
         * Hanya untuk variant compact: hero lebih tinggi di mobile supaya
         * konten di bawahnya bisa menimpa hero (pakai margin negatif di pemanggil)
         * tanpa menutupi judul. Desktop tidak berubah.
         */
        overlap?: boolean;
        /** Sembunyikan judul di mobile (tetap tampil di lg ke atas). */
        hideTitle?: boolean;
        /**
         * Sembunyikan seluruh teks hero (judul & subjudul) di mobile **tanpa
         * mengubah tinggi** (pakai `invisible`), lalu tampil di lg ke atas.
         * Dipakai halaman detail agar hero-nya persis setinggi halaman daftar.
         */
        blank?: boolean;
        /**
         * Di layar mobile, letakkan slot `actions` di area padding atas, di atas
         * konten (mis. kotak tanggal di atas sapaan), tanpa menambah tinggi hero.
         * Di sm ke atas tetap konten kiri, actions kanan.
         */
        actionsFirstOnMobile?: boolean;
    }>(),
    // JANGAN pakai function sebagai default: Vue menganggapnya factory
    // (resolvePropValue), sehingga komponen dipanggil tanpa konteks ->
    // "Cannot destructure property 'slots'" -> halaman blank.
    {
        breadcrumb: undefined,
        subtitle: undefined,
        icon: null,
        parentHref: undefined,
        breadcrumbLinks: undefined,
        variant: "compact",
        titleClass: undefined,
        subtitleClass: undefined,
        overlap: false,
        hideTitle: false,
        blank: false,
        actionsFirstOnMobile: false,
    },
);

const parts = computed(() =>
    (props.breadcrumb ?? "")
        .split(/[›>]/)
        .map((p) => p.trim())
        .filter(Boolean),
);

/** Breadcrumb tampil hanya jika ada >= 2 tingkat (pemisah `>` atau `›`). */
const showBreadcrumb = computed(() => parts.value.length >= 2);

/**
 * Segmen breadcrumb beserta href masing-masing. Segmen terakhir tidak pernah
 * berupa tautan. `breadcrumbLinks` menang atas `parentHref` untuk segmen yang
 * sama, sehingga breadcrumb bertingkat bisa menuju halaman berbeda.
 */
const partItems = computed(() =>
    parts.value.map((label, index) => ({
        label,
        href:
            index < parts.value.length - 1
                ? (props.breadcrumbLinks?.[index] ?? props.parentHref ?? null)
                : null,
    })),
);

/** Semua item menu (level atas + submenu) dari sidebar admin & mahasiswa. */
const menuItems = [...menuGroups, ...userMenuGroups].flatMap((g) => g.items);

/**
 * Ikon tampil dari prop `icon` manual; jika tidak ada, dicocokkan dari
 * data menu (case-insensitive) terhadap segmen pertama breadcrumb —
 * level atas dulu, lalu submenu (pakai ikon induknya). Tidak ada = tanpa ikon.
 */
const resolvedIcon = computed<Component | null>(() => {
    if (props.icon) return props.icon;

    const first = parts.value[0]?.toLowerCase();
    if (!first) return null;

    const top = menuItems.find((i) => i.label.toLowerCase() === first);
    if (top?.icon) return icons[top.icon];

    for (const item of menuItems) {
        if (item.children?.some((c) => c.label.toLowerCase() === first)) {
            return item.icon ? icons[item.icon] : null;
        }
    }

    return null;
});

/** Kelas ditulis utuh agar terbaca oleh Tailwind saat build. */
const styles = {
    full: {
        section: "px-6 pl-8 pt-14 pb-16 sm:px-8 sm:pl-10 sm:pt-16 sm:pb-20 lg:px-10 lg:pl-12",
        row: "mt-2 gap-4 sm:items-start",
        title: "text-[26px]",
        subtitle: "mt-2",
    },
    compact: {
        section: "px-6 pl-8 pt-6 pb-6 sm:px-8 sm:pl-10 sm:pt-7 sm:pb-7 lg:px-10 lg:pl-12",
        row: "mt-1.5 gap-3 sm:items-center",
        title: "text-[22px] sm:text-2xl",
        subtitle: "mt-1",
    },
} as const;

/**
 * Padding compact versi overlap: hero dibuat lebih tinggi sampai breakpoint lg,
 * supaya konten yang ditarik ke atas tetap menyisakan pita hero di atasnya.
 * Mulai lg kembali sama persis dengan compact biasa.
 */
const COMPACT_OVERLAP_SECTION =
    "px-6 pl-8 pt-10 pb-20 sm:px-8 sm:pl-10 sm:pt-7 sm:pb-20 lg:px-10 lg:pl-12 lg:pb-7";

const s = computed(() => styles[props.variant]);

/**
 * Di mobile, actions diletakkan di area padding atas (absolute) supaya tetap
 * di atas konten tanpa menambah tinggi hero. Di sm ke atas kembali sejajar
 * di kanan konten.
 */
const actionsClass = computed(() =>
    props.actionsFirstOnMobile
        ? "absolute right-0 -top-10 flex w-auto flex-wrap items-center gap-2 sm:static sm:shrink-0"
        : "flex w-full flex-wrap items-center gap-2 sm:w-auto sm:shrink-0",
);

const sectionClass = computed(() =>
    props.overlap && props.variant === "compact" ? COMPACT_OVERLAP_SECTION : s.value.section,
);

const titleVisibilityClass = computed(() => {
    if (props.blank) return "invisible lg:visible";

    return props.hideTitle ? "hidden lg:block" : "";
});

const subtitleVisibilityClass = computed(() => (props.blank ? "invisible lg:visible" : ""));
</script>

<template>
    <section
        class="relative -mx-4 -mt-6 overflow-hidden rounded-b-2xl bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] md:-mx-6"
        :class="sectionClass"
    >
        <div
            class="pointer-events-none absolute inset-0"
            style="
                background-image: radial-gradient(rgba(255, 255, 255, 0.18) 1px, transparent 1px);
                background-size: 16px 16px;
                -webkit-mask-image: radial-gradient(circle at bottom right, black 0%, transparent 55%);
                mask-image: radial-gradient(circle at bottom right, black 0%, transparent 55%);
            "
        />

        <div class="relative">
            <p v-if="showBreadcrumb" class="flex flex-wrap items-center gap-1.5 text-xs text-white/70">
                <component :is="resolvedIcon" v-if="resolvedIcon" class="size-3.5 shrink-0" aria-hidden="true" />

                <template v-for="(item, index) in partItems" :key="index">
                    <span v-if="index > 0" aria-hidden="true">›</span>

                    <Link
                        v-if="item.href"
                        :href="item.href"
                        class="hover:text-white hover:underline underline-offset-2"
                    >
                        {{ item.label }}
                    </Link>

                    <span v-else>{{ item.label }}</span>
                </template>
            </p>

            <div class="flex flex-col sm:flex-row sm:justify-between" :class="s.row">
                <div class="min-w-0">
                    <slot name="pretitle" />

                    <h1 class="font-bold leading-tight text-white" :class="[s.title, titleClass, titleVisibilityClass]">
                        {{ title }}
                    </h1>

                    <p
                        v-if="subtitle || $slots.subtitle"
                        class="max-w-xl text-sm text-slate-300"
                        :class="cn(s.subtitle, subtitleClass, subtitleVisibilityClass)"
                    >
                        <slot name="subtitle">{{ subtitle }}</slot>
                    </p>

                    <slot />
                </div>

                <div v-if="$slots.actions" :class="actionsClass">
                    <slot name="actions" />
                </div>
            </div>
        </div>
    </section>
</template>
