<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import type { HeroFotoPublik } from "@/types/informasiPublik";

const props = defineProps<{
    heroFotos: HeroFotoPublik[];
}>();

const INTERVAL_MS = 5000;

const foto = computed(() => (props.heroFotos ?? []).filter((item) => item.url));
const punyaFoto = computed(() => foto.value.length > 0);

const aktif = ref(0);
const terjeda = ref(false);
const kurangiGerak = ref(false);

const fotoAktif = computed(() => foto.value[aktif.value]?.url ?? "");

let timer: ReturnType<typeof setInterval> | null = null;
let media: MediaQueryList | null = null;

const berhenti = () => {
    if (timer) {
        clearInterval(timer);
        timer = null;
    }
};

const mulai = () => {
    berhenti();

    if (foto.value.length < 2 || kurangiGerak.value || terjeda.value) {
        return;
    }

    timer = setInterval(() => {
        aktif.value = (aktif.value + 1) % foto.value.length;
    }, INTERVAL_MS);
};

const ke = (index: number) => {
    aktif.value = index;
    mulai();
};

const pindah = (langkah: number) => {
    const jumlah = foto.value.length;

    if (jumlah === 0) {
        return;
    }

    aktif.value = (aktif.value + langkah + jumlah) % jumlah;
    mulai();
};

const jeda = () => {
    terjeda.value = true;
    berhenti();
};

const lanjut = () => {
    terjeda.value = false;
    mulai();
};

const aturGerak = () => {
    kurangiGerak.value = media?.matches ?? false;

    if (kurangiGerak.value) {
        berhenti();
    } else {
        mulai();
    }
};

onMounted(() => {
    media = window.matchMedia("(prefers-reduced-motion: reduce)");
    kurangiGerak.value = media.matches;
    media.addEventListener("change", aturGerak);
    mulai();
});

onBeforeUnmount(() => {
    berhenti();
    media?.removeEventListener("change", aturGerak);
});

watch(
    () => foto.value.length,
    (jumlah) => {
        if (aktif.value >= jumlah) {
            aktif.value = 0;
        }

        mulai();
    },
);
</script>

<template>
    <section
        id="beranda"
        class="group relative landing-section overflow-hidden"
        :class="punyaFoto
            ? 'aspect-[3/1] w-full bg-[#EAF2FF] xl:max-h-[440px]'
            : 'h-24 bg-gradient-to-b from-[#EAF2FF] to-[#F5F8FE]'"
        @mouseenter="jeda"
        @mouseleave="lanjut"
        @focusin="jeda"
        @focusout="lanjut"
    >
        <template v-if="punyaFoto && fotoAktif">
            <Transition name="hero-fade">
                <img
                    :key="aktif"
                    :src="fotoAktif"
                    alt=""
                    aria-hidden="true"
                    fetchpriority="high"
                    class="absolute inset-0 h-full w-full object-cover object-center"
                >
            </Transition>
        </template>

        <!-- Navigasi kiri/kanan: panah kecil, hanya muncul saat kursor berada di hero (perangkat dengan mouse), tidak tampil di mobile/layar sentuh -->
        <template v-if="foto.length > 1">
            <button
                type="button"
                aria-label="Foto sebelumnya"
                class="absolute top-1/2 left-3 z-20 hidden -translate-y-1/2 p-1.5 text-white opacity-0 drop-shadow-[0_1px_3px_rgba(0,0,0,0.6)] transition duration-200 group-hover:opacity-100 hover:scale-110 focus:outline-none focus-visible:opacity-100 focus-visible:ring-2 focus-visible:ring-white [@media(hover:hover)_and_(pointer:fine)]:block"
                @click="pindah(-1)"
            >
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                </svg>
            </button>

            <button
                type="button"
                aria-label="Foto berikutnya"
                class="absolute top-1/2 right-3 z-20 hidden -translate-y-1/2 p-1.5 text-white opacity-0 drop-shadow-[0_1px_3px_rgba(0,0,0,0.6)] transition duration-200 group-hover:opacity-100 hover:scale-110 focus:outline-none focus-visible:opacity-100 focus-visible:ring-2 focus-visible:ring-white [@media(hover:hover)_and_(pointer:fine)]:block"
                @click="pindah(1)"
            >
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
            </button>

            <!-- Gradien tipis agar titik penanda tetap terbaca di foto terang. -->
            <div
                class="pointer-events-none absolute inset-x-0 bottom-0 h-10 bg-gradient-to-t from-slate-900/55 to-transparent sm:h-20"
                aria-hidden="true"
            />

            <!-- Titik penanda -->
            <div class="absolute inset-x-0 bottom-1.5 z-20 flex justify-center gap-1.5 sm:bottom-4 sm:gap-2" aria-label="Pilih foto hero">
                <button
                    v-for="(item, index) in foto"
                    :key="item.id"
                    type="button"
                    class="h-1.5 rounded-full transition-all duration-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-white sm:h-2.5"
                    :class="index === aktif
                        ? 'w-4 bg-white sm:w-6'
                        : 'w-1.5 bg-white/50 hover:bg-white/80 sm:w-2.5'"
                    :aria-label="`Tampilkan foto ${index + 1}`"
                    :aria-current="index === aktif ? 'true' : undefined"
                    @click="ke(index)"
                />
            </div>
        </template>
    </section>
</template>

<style scoped>
.hero-fade-enter-active,
.hero-fade-leave-active {
    transition: opacity 700ms ease;
}

.hero-fade-enter-from,
.hero-fade-leave-to {
    opacity: 0;
}
</style>
