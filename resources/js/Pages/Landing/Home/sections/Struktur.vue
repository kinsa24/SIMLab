<script setup lang="ts">
import { computed } from "vue";
import type { StrukturPublik } from "@/types/informasiPublik";

const props = defineProps<{
    items: StrukturPublik[];
}>();

const isKepalaLab = (jabatan: string | null | undefined) => {
    const normalized = (jabatan ?? "")
        .trim()
        .toLowerCase()
        .replace(/\s+/g, " ");

    return /\bkepala\s+(lab|laboratorium)\b/.test(normalized);
};

const kepalaLab = computed(() => {
    return props.items.find((item) => isKepalaLab(item.jabatan));
});

const anggota = computed(() => {
    return props.items.filter(
        (item) => !isKepalaLab(item.jabatan),
    );
});

const inisial = (nama: string | null | undefined) => {
    if (!nama) return "?";

    return nama
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((kata) => kata.charAt(0).toUpperCase())
        .join("");
};
</script>

<template>
    <section id="struktur-organisasi" class="landing-section landing-section-min py-16">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <header>
                <h2 class="text-2xl font-bold text-slate-900 sm:text-3xl">
                    Struktur Organisasi Laboratorium
                </h2>
                <span class="mt-2 block h-1 w-12 rounded-full bg-blue-600" aria-hidden="true"></span>
                <p class="mt-2 text-sm text-slate-600">
                    Struktur organisasi laboratorium Jurusan Teknik Informatika dan Komputer UNM.
                </p>
            </header>

            <!-- Kepala Laboratorium -->
            <div v-if="kepalaLab" class="kepala-wrapper">
                <div class="anggota-card kepala-card">
                    <div class="foto-wrapper foto-kepala">
                        <img
                            v-if="kepalaLab.url_foto"
                            :src="kepalaLab.url_foto"
                            :alt="kepalaLab.nama"
                            loading="lazy"
                            class="foto"
                        />

                        <div v-else class="foto-fallback">
                            {{ inisial(kepalaLab.nama) }}
                        </div>
                    </div>

                    <h3 class="nama">
                        {{ kepalaLab.nama }}
                    </h3>

                    <p class="jabatan">
                        {{ kepalaLab.jabatan }}
                    </p>
                </div>
            </div>

            <div
                v-if="kepalaLab && anggota.length"
                class="garis-pemisah-horizontal"
                aria-hidden="true"
            ></div>

            <!-- Admin dan Staf -->
            <div v-if="anggota.length" class="anggota-wrapper">
                <article
                    v-for="item in anggota"
                    :key="item.id"
                    class="anggota-card anggota-item"
                >
                    <div class="foto-wrapper foto-anggota">
                        <img
                            v-if="item.url_foto"
                            :src="item.url_foto"
                            :alt="item.nama"
                            loading="lazy"
                            class="foto"
                        />

                        <div v-else class="foto-fallback">
                            {{ inisial(item.nama) }}
                        </div>
                    </div>

                    <h3 class="nama">
                        {{ item.nama }}
                    </h3>

                    <p class="jabatan">
                        {{ item.jabatan }}
                    </p>
                </article>
            </div>

            <div v-if="!items.length" class="kosong">
                <p>Struktur organisasi belum tersedia.</p>
            </div>
        </div>
    </section>
</template>

<style scoped>
/*
   Tampilan di semua ukuran layar sama seperti desktop
   (kepala di atas, anggota 3 kolom). Ukuran foto, teks,
   dan jarak mengecil otomatis mengikuti lebar layar
   lewat clamp(min, ikut-layar, maks desktop).
*/

/*
   KARTU ANGGOTA
*/

.anggota-card {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    min-width: 0;
}

.kepala-wrapper {
    display: flex;
    justify-content: center;
    width: 100%;
    margin-top: clamp(24px, 6vw, 40px);
}

.kepala-card {
    /* Lebih lebar agar nama lengkap (dengan gelar) tidak turun baris. */
    max-width: 480px;
}

/*
   FOTO KOTAK
*/

.foto-wrapper {
    flex-shrink: 0;
    overflow: hidden;
    border-radius: 8px;
    background: #f1f5f9;
    border: clamp(2px, 0.8vw, 4px) solid white;
    box-shadow:
        0 2px 8px rgba(15, 23, 42, 0.10),
        0 0 0 1px #e2e8f0;
}

.foto-kepala {
    width: clamp(100px, 28vw, 160px);
    height: clamp(100px, 28vw, 160px);
}

.foto-anggota {
    width: clamp(64px, 20vw, 128px);
    height: clamp(64px, 20vw, 128px);
}

.foto {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: top center;
}

.foto-fallback {
    display: flex;
    width: 100%;
    height: 100%;
    align-items: center;
    justify-content: center;
    background: #eff6ff;
    color: #2563eb;
    font-size: clamp(18px, 5vw, 32px);
    font-weight: 700;
}

/*
   NAMA DAN JABATAN
*/

.nama {
    margin-top: clamp(8px, 2.5vw, 16px);
    color: #1e293b;
    font-size: clamp(12px, 3.2vw, 16px);
    font-weight: 700;
    line-height: 1.5;
    overflow-wrap: anywhere;
}

/* Di layar lebar, nama cukup lebar untuk satu baris. */
@media (min-width: 1024px) {
    .nama {
        white-space: nowrap;
    }
}

.jabatan {
    margin-top: 5px;
    color: #64748b;
    font-size: clamp(10px, 2.8vw, 14px);
    line-height: 1.6;
    overflow-wrap: anywhere;
}

/*
   GARIS PEMISAH HORIZONTAL
*/

.garis-pemisah-horizontal {
    width: 100%;
    max-width: 1080px;
    height: 2px;
    background: #cbd5e1;
    margin: clamp(24px, 6vw, 40px) auto;
    border-radius: 2px;
}

/*
   GRID ANGGOTA (maksimal 3 per baris, baris terakhir di tengah)
*/

.anggota-wrapper {
    --gap-kolom: clamp(8px, 3vw, 32px);
    display: flex;
    flex-wrap: wrap;
    /* Baris yang belum penuh otomatis ke tengah (bukan menempel kiri). */
    justify-content: center;
    column-gap: var(--gap-kolom);
    row-gap: clamp(24px, 6vw, 48px);
    width: 100%;
    max-width: 1080px;
    margin-inline: auto;
}

.anggota-item {
    flex: 0 0 calc((100% - 2 * var(--gap-kolom)) / 3);
    max-width: calc((100% - 2 * var(--gap-kolom)) / 3);
    min-width: 0;
    padding: 0 clamp(0px, 1.5vw, 12px);
}

/*
   EMPTY STATE
*/

.kosong {
    padding: 48px 16px;
    text-align: center;
    color: #94a3b8;
    font-size: 14px;
}
</style>
