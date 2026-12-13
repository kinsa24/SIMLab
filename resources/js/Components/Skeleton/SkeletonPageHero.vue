<script setup lang="ts">
import { computed } from "vue";
import { cn } from "@/lib/utils";
import Skeleton from "./Skeleton.vue";

/**
 * Replika kerangka `PageHero` untuk skeleton halaman.
 *
 * Padding dan margin disalin persis dari `Components/Hero/PageHero.vue`
 * (termasuk margin negatif terhadap padding layout), supaya tinggi hero
 * tidak berubah saat isi asli muncul. Bar shimmer memakai opacity rendah
 * agar tetap terbaca di atas gradient navy.
 */
const props = withDefaults(
    defineProps<{
        variant?: "compact" | "full";
        /** Tampilkan placeholder breadcrumb di atas judul. */
        withBreadcrumb?: boolean;
        /** Tampilkan placeholder baris deskripsi. */
        withSubtitle?: boolean;
        /** Override jarak kelas subtitle (mis. "mt-1"). */
        subtitleClass?: string;
        /** Tampilkan placeholder tombol aksi di kanan judul. */
        withActions?: boolean;
        /** Di mobile, placeholder aksi tampil di area padding atas (sama seperti PageHero). */
        actionsFirstOnMobile?: boolean;
        /** Hero compact lebih tinggi di mobile supaya konten di bawahnya bisa menimpa. */
        overlap?: boolean;
        /** Sembunyikan seluruh teks di mobile tanpa mengubah tinggi (sama seperti PageHero). */
        blank?: boolean;
        /** Sembunyikan placeholder judul di mobile (tetap tampil di lg ke atas). */
        hideTitle?: boolean;
    }>(),
    {
        variant: "compact",
        withBreadcrumb: false,
        withSubtitle: true,
        subtitleClass: undefined,
        withActions: false,
        actionsFirstOnMobile: false,
        overlap: false,
        blank: false,
        hideTitle: false,
    },
);

/** Kelas ditulis utuh (bukan dirangkai) agar terbaca Tailwind saat build. */
const styles = {
    full: {
        section: "px-6 pl-8 pt-14 pb-16 sm:px-8 sm:pl-10 sm:pt-16 sm:pb-20 lg:px-10 lg:pl-12",
        row: "mt-2 gap-4 sm:items-start",
        title: "h-8 w-64",
        subtitle: "mt-2 h-5 w-80",
    },
    compact: {
        section: "px-6 pl-8 pt-6 pb-6 sm:px-8 sm:pl-10 sm:pt-7 sm:pb-7 lg:px-10 lg:pl-12",
        row: "mt-1.5 gap-3 sm:items-center",
        title: "h-7 w-56",
        subtitle: "mt-1 h-5 w-72",
    },
} as const;

/** Salinan aturan overlap PageHero: tinggi ekstra hanya sampai breakpoint lg. */
const COMPACT_OVERLAP_SECTION =
    "px-6 pl-8 pt-10 pb-20 sm:px-8 sm:pl-10 sm:pt-7 sm:pb-20 lg:px-10 lg:pl-12 lg:pb-7";

const s = styles[props.variant];

const sectionClass = computed(() =>
    props.overlap && props.variant === "compact" ? COMPACT_OVERLAP_SECTION : s.section,
);

const titleVisibilityClass = computed(() => {
    if (props.blank) return "invisible lg:visible";

    return props.hideTitle ? "hidden lg:block" : "";
});

const subtitleVisibilityClass = computed(() => (props.blank ? "invisible lg:visible" : ""));

/** Sama dengan PageHero: mobile menaruh aksi di area padding atas. */
const actionsClass = computed(() =>
    props.actionsFirstOnMobile
        ? "absolute left-0 -top-10 flex w-auto flex-wrap items-center gap-2 sm:static sm:shrink-0"
        : "flex w-full flex-wrap items-center gap-2 sm:w-auto sm:shrink-0",
);
</script>

<template>
    <section
        class="relative -mx-4 -mt-6 overflow-hidden rounded-b-2xl bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] md:-mx-6"
        :class="sectionClass"
        aria-hidden="true"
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
            <Skeleton v-if="props.withBreadcrumb" class="h-3 w-28 rounded opacity-20" />

            <div class="flex flex-col sm:flex-row sm:justify-between" :class="s.row">
                <div class="min-w-0">
                    <Skeleton class="rounded-md opacity-20" :class="[s.title, titleVisibilityClass]" />
                    <Skeleton
                        v-if="props.withSubtitle"
                        class="max-w-full rounded opacity-20"
                        :class="cn(s.subtitle, props.subtitleClass, subtitleVisibilityClass)"
                    />
                </div>

                <div v-if="props.withActions" :class="actionsClass">
                    <slot name="actions">
                        <Skeleton class="h-8 w-36 rounded-lg opacity-20" />
                    </slot>
                </div>
            </div>
        </div>
    </section>
</template>
