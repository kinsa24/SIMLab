<script setup lang="ts">
import { computed } from "vue";
import type { TentangPublik } from "@/types/informasiPublik";

const props = defineProps<{
    tentang: TentangPublik;
}>();

const adaIsi = computed(
    () => Boolean(props.tentang.judul?.trim()) || Boolean(props.tentang.deskripsi?.trim()) || Boolean(props.tentang.url_gambar),
);
</script>

<template>
    <section v-if="adaIsi" id="tentang" class="landing-section landing-section-min bg-white py-16">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="grid items-center gap-8" :class="tentang.url_gambar ? 'lg:grid-cols-2 lg:gap-12' : ''">
                <div class="min-w-0">
                    <h2 v-if="tentang.judul" class="text-2xl font-bold text-blue-950 sm:text-3xl">
                        {{ tentang.judul }}
                    </h2>

                    <span class="mt-2 block h-1 w-12 rounded-full bg-blue-600" aria-hidden="true"></span>
                    
                    <p v-if="tentang.deskripsi" class="mt-2 whitespace-pre-line text-base leading-relaxed text-slate-600">
                        {{ tentang.deskripsi }}
                    </p>
                </div>

                <div v-if="tentang.url_gambar" class="min-w-0">
                    <img
                        :src="tentang.url_gambar"
                        :alt="tentang.judul ?? 'Tentang SIM Lab'"
                        loading="lazy"
                        class="h-64 w-full rounded-2xl object-cover shadow-lg sm:h-80 lg:h-[360px]"
                    />
                </div>
            </div>
        </div>
    </section>
</template>
