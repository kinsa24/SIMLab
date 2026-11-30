<script setup lang="ts">
import { nextTick, onMounted, ref, watch } from "vue";
import { ImageOff } from "lucide-vue-next";

/**
 * Area gambar barang dengan rasio tetap (default 4:3).
 *
 * Gambar utama ditampilkan utuh (object-contain) supaya tidak terpotong.
 * Warna latar kotak diambil otomatis dari piksel tepi foto, jadi sisa ruang
 * di kiri/kanan atau atas/bawah berwarna sama dengan latar foto dan tidak
 * terlihat sebagai ruang kosong.
 *
 * Jika warna tepi tidak bisa dibaca (mis. gambar dari domain lain tanpa
 * CORS), dipakai cadangan: blur dari gambar yang sama (kalau `blur` true).
 */
const props = withDefaults(
    defineProps<{
        src?: string | null;
        alt?: string;
        /** Ukuran ikon fallback saat barang belum punya gambar. */
        iconClass?: string;
        /** Kelas rasio Tailwind, mis. "aspect-[3/2]", "aspect-square". */
        ratioClass?: string;
        /** Cadangan: blur dari gambar bila warna tepi gagal diambil. */
        blur?: boolean;
    }>(),
    {
        src: null,
        alt: "",
        iconClass: "h-8 w-8",
        ratioClass: "aspect-[4/3]",
        blur: true,
    },
);

const imgEl = ref<HTMLImageElement | null>(null);
const bgColor = ref<string | null>(null);

/** Rata-rata warna piksel di tepi gambar (transparan dianggap putih). */
function sampleBackground() {
    const img = imgEl.value;
    if (!img || !img.naturalWidth) return;

    try {
        const size = 24;
        const canvas = document.createElement("canvas");
        canvas.width = size;
        canvas.height = size;

        const ctx = canvas.getContext("2d", { willReadFrequently: true });
        if (!ctx) return;

        ctx.drawImage(img, 0, 0, size, size);
        const { data } = ctx.getImageData(0, 0, size, size);

        let r = 0;
        let g = 0;
        let b = 0;
        let n = 0;

        for (let y = 0; y < size; y++) {
            for (let x = 0; x < size; x++) {
                const isEdge = x === 0 || y === 0 || x === size - 1 || y === size - 1;
                if (!isEdge) continue;

                const i = (y * size + x) * 4;
                const a = data[i + 3] / 255;
                r += data[i] * a + 255 * (1 - a);
                g += data[i + 1] * a + 255 * (1 - a);
                b += data[i + 2] * a + 255 * (1 - a);
                n++;
            }
        }

        if (n > 0) {
            bgColor.value = `rgb(${Math.round(r / n)}, ${Math.round(g / n)}, ${Math.round(b / n)})`;
        }
    } catch {
        // Canvas tercemar (CORS): pakai cadangan blur
        bgColor.value = null;
    }
}

onMounted(() => {
    if (imgEl.value?.complete) sampleBackground();
});

watch(
    () => props.src,
    async () => {
        bgColor.value = null;
        await nextTick();
        if (imgEl.value?.complete) sampleBackground();
    },
);
</script>

<template>
    <div
        class="relative w-full shrink-0 overflow-hidden transition-colors duration-200"
        :class="[ratioClass, src ? 'bg-white dark:bg-gray-900' : 'bg-gray-100 dark:bg-gray-800']"
        :style="bgColor ? { backgroundColor: bgColor } : undefined"
    >
        <template v-if="src">
            <!-- Cadangan: blur dari gambar yang sama, hanya bila warna tepi gagal diambil -->
            <div
                v-if="blur && !bgColor"
                class="absolute inset-0 scale-110 bg-cover bg-center opacity-60 blur-xl dark:opacity-40"
                :style="{ backgroundImage: `url('${src}')` }"
                aria-hidden="true"
            />

            <!-- Gambar utama: utuh, tidak terpotong -->
            <img
                ref="imgEl"
                :src="src"
                :alt="alt"
                loading="lazy"
                decoding="async"
                class="absolute inset-0 h-full w-full object-contain"
                @load="sampleBackground"
            />
        </template>

        <div v-else class="flex h-full w-full items-center justify-center text-gray-400 dark:text-gray-500">
            <ImageOff :class="iconClass" />
        </div>

        <!-- Overlay dari pemakai (mis. badge status stok) -->
        <slot />
    </div>
</template>
