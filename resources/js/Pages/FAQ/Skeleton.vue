<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";

/**
 * Skeleton halaman FAQ (`FAQ/index.vue`): hero, daftar akordeon per kategori
 * (lebar maksimum 3xl), lalu pita kontak full-bleed di bawahnya.
 */
</script>

<template>
    <div aria-hidden="true">
        <div class="mb-10">
            <SkeletonPageHero variant="compact" />
        </div>

        <!-- FaqList: max-w-3xl, tiap kategori berjarak mb-6 -->
        <div class="mx-auto max-w-3xl">
            <section v-for="kategori in 2" :key="kategori" class="mb-6 last:mb-0">
                <Skeleton class="h-4 w-32" />
                <div class="mt-2 mb-4 h-px w-full bg-slate-200 dark:bg-slate-800" />

                <div class="space-y-1.5">
                    <div
                        v-for="faq in 3"
                        :key="faq"
                        class="flex items-start justify-between gap-4 rounded-lg border border-slate-200 bg-white px-5 py-4 shadow-sm dark:border-slate-700 dark:bg-slate-800"
                    >
                        <Skeleton class="h-3.5 w-2/3" />
                        <Skeleton class="size-4 shrink-0 rounded" />
                    </div>
                </div>
            </section>
        </div>

        <!-- ContactSection: pita full-bleed (di luar kolom max-w-3xl) -->
        <section
            class="-mx-4 -mb-4 mt-16 border-t border-[#D3E1F5] bg-[#E8F0FB] px-6 py-16 text-center dark:border-[#1E314E] dark:bg-[#16233A] md:-mx-6 md:-mb-6"
        >
            <Skeleton class="mx-auto h-7 w-64 max-w-full" />
            <Skeleton class="mx-auto mt-3 h-3 w-80 max-w-full" />

            <div class="mt-8 flex justify-center">
                <div
                    class="inline-flex min-w-[12rem] flex-col items-center gap-1 rounded-lg border border-slate-200 bg-white px-8 py-6 shadow-sm dark:border-slate-700 dark:bg-slate-900"
                >
                    <Skeleton class="mb-2 size-11 rounded-full" />
                    <Skeleton class="h-3.5 w-24" />
                    <Skeleton class="h-2.5 w-20" />
                </div>
            </div>
        </section>
    </div>
</template>