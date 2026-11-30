<script setup lang="ts">
import { toRef } from "vue";
import PageHero from "@/Components/Hero/PageHero.vue";
import InputError from "@/Components/Input/InputError.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import AuditLabel from "@/Components/Audit/AuditLabel.vue";
import TabNav from "../TabNav.vue";
import type { TabKey } from "../tabs";
import type { HeroFotoPublik, PengaturanMap } from "@/types/informasiPublik";
import { usePengaturan } from "./composables/usePengaturan";

const props = defineProps<{
    pengaturan: PengaturanMap;
    heroFotos: HeroFotoPublik[];
}>();

const emit = defineEmits<{
    (e: "pilih", tab: TabKey): void;
}>();

const { BATAS_FOTO, form, fotos, inputBerkas, peringatan, sisaSlot, errorFoto, pilihBerkas, pindah, hapusFoto, simpan } = usePengaturan(
    toRef(props, "pengaturan"),
    toRef(props, "heroFotos"),
);
</script>

<template>
    <div>
        <div class="font-sans space-y-6">
            <PageHero
                breadcrumb="Hero & Footer"
                title="Hero & Footer"
                subtitle="Kelola foto hero, layanan, dan informasi footer halaman publik."
            />

            <TabNav active="pengaturan" @pilih="emit('pilih', $event)" />

            <form class="space-y-6" @submit.prevent="simpan">
                <section class="space-y-5 rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
                    <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">Hero</h2>

                    <div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-xs font-medium text-gray-700 dark:text-gray-300">Foto Latar Hero</span>
                            <span
                                class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                            >
                                {{ fotos.length }}/{{ BATAS_FOTO }}
                            </span>
                        </div>
                        <p class="mt-1 flex italic items-start gap-1 text-xs text-red-500 dark:text-red-400">
                            <span class="leading-none">*</span>
                            <span>
                                Foto tampil sebagai carousel dan berganti otomatis tiap 5 detik bila ada minimal 2 foto. Urutan di bawah
                                menentukan urutan tayang. Maksimal {{ BATAS_FOTO }} foto.
                            </span>
                        </p>
                        <p class="mt-1 italic text-xs text-red-500 dark:text-red-400">
                            Agar tidak ada bagian foto yang terpotong, gunakan foto landscape dengan perbandingan sekitar 16:5 (contoh
                            1920×600 px).
                        </p>

                        <p
                            v-if="fotos.length === 1"
                            class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-700 dark:bg-amber-500/10 dark:text-amber-300"
                        >
                            Baru ada 1 foto, jadi hero belum berganti otomatis. Tambahkan minimal 1 foto lagi, lalu klik Simpan Pengaturan.
                        </p>

                        <p
                            v-if="fotos.length === 0"
                            class="mt-3 rounded-lg border border-dashed border-gray-300 py-6 text-center text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400"
                        >
                            Belum ada foto hero. Hero memakai latar gradien.
                        </p>

                        <ul v-else class="mt-3 space-y-3">
                            <li
                                v-for="(foto, index) in fotos"
                                :key="foto.token"
                                class="flex items-center gap-3 rounded-xl border border-gray-200 p-3 dark:border-gray-700"
                            >
                                <span
                                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-gray-100 text-xs font-bold text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                                >
                                    {{ index + 1 }}
                                </span>

                                <img
                                    v-if="foto.preview"
                                    :src="foto.preview"
                                    alt=""
                                    class="h-16 w-24 shrink-0 rounded-lg border border-gray-200 object-cover dark:border-gray-700"
                                />
                                <div
                                    v-else
                                    class="flex h-16 w-24 shrink-0 items-center justify-center rounded-lg border border-dashed border-gray-300 text-xs text-gray-400 dark:border-gray-700"
                                >
                                    Tanpa gambar
                                </div>

                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium text-gray-700 dark:text-gray-200">
                                        {{ foto.file?.name ?? `Foto ${index + 1}` }}
                                    </p>
                                    <p
                                        class="mt-0.5 text-xs"
                                        :class="foto.file ? 'text-blue-600 dark:text-blue-400' : 'text-gray-500 dark:text-gray-400'"
                                    >
                                        {{ foto.file ? "Unggahan baru" : "Tersimpan" }}
                                    </p>
                                </div>

                                <div class="flex shrink-0 items-center gap-1.5">
                                    <button
                                        type="button"
                                        class="rounded-lg border border-gray-300 px-2.5 py-1.5 text-sm text-gray-600 transition-colors hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
                                        :disabled="index === 0"
                                        :aria-label="`Naikkan foto ${index + 1}`"
                                        @click="pindah(index, -1)"
                                    >
                                        ↑
                                    </button>
                                    <button
                                        type="button"
                                        class="rounded-lg border border-gray-300 px-2.5 py-1.5 text-sm text-gray-600 transition-colors hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
                                        :disabled="index === fotos.length - 1"
                                        :aria-label="`Turunkan foto ${index + 1}`"
                                        @click="pindah(index, 1)"
                                    >
                                        ↓
                                    </button>
                                    <button
                                        type="button"
                                        class="rounded-lg border border-red-200 px-2.5 py-1.5 text-sm text-red-600 transition-colors hover:bg-red-50 dark:border-red-900 dark:text-red-400 dark:hover:bg-red-950"
                                        :aria-label="`Hapus foto ${index + 1}`"
                                        @click="hapusFoto(index)"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </li>
                        </ul>

                        <div class="mt-4">
                            <input
                                ref="inputBerkas"
                                type="file"
                                multiple
                                accept="image/jpeg,image/png,image/webp"
                                :disabled="sisaSlot === 0"
                                class="block w-full text-[13px] text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-blue-700 disabled:cursor-not-allowed disabled:opacity-60 dark:text-gray-300 dark:file:bg-blue-500/15 dark:file:text-blue-300"
                                @change="pilihBerkas"
                            />
                            <p class="mt-2 text-xs italic text-red-500 dark:text-red-400">
                                <span class="leading-none">*</span>
                                <template v-if="sisaSlot > 0">
                                    Pilih beberapa foto sekaligus. Bisa menambah {{ sisaSlot }} foto lagi. JPG, PNG, atau WEBP; maksimal 5
                                    MB per foto.
                                </template>
                                <template v-else>
                                    Batas {{ BATAS_FOTO }} foto sudah tercapai. Hapus salah satu foto untuk menambah yang baru.
                                </template>
                            </p>
                            <p v-if="peringatan" class="mt-1 text-xs text-amber-600 dark:text-amber-400">
                                {{ peringatan }}
                            </p>
                            <InputError v-for="pesan in errorFoto" :key="pesan" :message="pesan" />
                            <InputError :message="form.errors.hero_foto_urutan" />
                        </div>
                    </div>

                    <AuditLabel tipe="pengaturan_hero" :id="1" awal="Diunggah oleh" />
                </section>

                <section class="space-y-5 rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
                    <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">Layanan</h2>
                    <div>
                        <label for="layanan_peminjaman" class="text-xs font-medium text-gray-700 dark:text-gray-300"
                            >Peminjaman Barang</label
                        >
                        <textarea
                            id="layanan_peminjaman"
                            v-model="form.layanan_peminjaman"
                            rows="2"
                            required
                            class="mt-1.5 block w-full rounded-lg border-gray-300 text-[13px] dark:border-gray-700 dark:bg-gray-950"
                        />
                        <InputError :message="form.errors.layanan_peminjaman" />
                    </div>
                    <div>
                        <label for="layanan_pengembalian" class="text-xs font-medium text-gray-700 dark:text-gray-300">Pengembalian</label>
                        <textarea
                            id="layanan_pengembalian"
                            v-model="form.layanan_pengembalian"
                            rows="2"
                            required
                            class="mt-1.5 block w-full rounded-lg border-gray-300 text-[13px] dark:border-gray-700 dark:bg-gray-950"
                        />
                        <InputError :message="form.errors.layanan_pengembalian" />
                    </div>
                    <div>
                        <label for="layanan_bebas_lab" class="text-xs font-medium text-gray-700 dark:text-gray-300">Surat Bebas Lab</label>
                        <textarea
                            id="layanan_bebas_lab"
                            v-model="form.layanan_bebas_lab"
                            rows="2"
                            required
                            class="mt-1.5 block w-full rounded-lg border-gray-300 text-[13px] dark:border-gray-700 dark:bg-gray-950"
                        />
                        <InputError :message="form.errors.layanan_bebas_lab" />
                    </div>

                    <AuditLabel tipe="pengaturan_layanan" :id="1" />
                </section>

                <section class="space-y-5 rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
                    <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">Footer</h2>
                    <div>
                        <label for="footer_subjudul" class="text-xs font-medium text-gray-700 dark:text-gray-300"
                            >Subjudul / Nama Institusi</label
                        >
                        <input
                            id="footer_subjudul"
                            v-model="form.footer_subjudul"
                            placeholder="Laboratorium Jurusan Teknik Informatika dan Komputer Fakultas Teknik Universitas Negeri Makassar"
                            class="mt-1.5 block w-full rounded-lg border-gray-300 text-[13px] dark:border-gray-700 dark:bg-gray-950"
                        />
                        <InputError :message="form.errors.footer_subjudul" />
                    </div>
                    <div>
                        <label for="footer_deskripsi" class="text-xs font-medium text-gray-700 dark:text-gray-300">Deskripsi</label>
                        <textarea
                            id="footer_deskripsi"
                            v-model="form.footer_deskripsi"
                            rows="3"
                            required
                            class="mt-1.5 block w-full rounded-lg border-gray-300 text-[13px] dark:border-gray-700 dark:bg-gray-950"
                        />
                        <InputError :message="form.errors.footer_deskripsi" />
                    </div>
                    <div class="grid gap-5 md:grid-cols-2">
                        <div>
                            <label for="footer_alamat" class="text-xs font-medium text-gray-700 dark:text-gray-300">Alamat</label>
                            <input
                                id="footer_alamat"
                                v-model="form.footer_alamat"
                                required
                                class="mt-1.5 block w-full rounded-lg border-gray-300 text-[13px] dark:border-gray-700 dark:bg-gray-950"
                            />
                            <InputError :message="form.errors.footer_alamat" />
                        </div>
                        <div>
                            <label for="footer_kontak" class="text-xs font-medium text-gray-700 dark:text-gray-300">Kontak</label>
                            <input
                                id="footer_kontak"
                                v-model="form.footer_kontak"
                                required
                                class="mt-1.5 block w-full rounded-lg border-gray-300 text-[13px] dark:border-gray-700 dark:bg-gray-950"
                            />
                            <InputError :message="form.errors.footer_kontak" />
                        </div>
                    </div>
                    <div class="grid gap-5 md:grid-cols-2">
                        <div>
                            <label for="footer_telepon" class="text-xs font-medium text-gray-700 dark:text-gray-300"
                                >Telepon (opsional)</label
                            >
                            <input
                                id="footer_telepon"
                                v-model="form.footer_telepon"
                                type="tel"
                                placeholder="Contoh: 0853-7122-4040"
                                class="mt-1.5 block w-full rounded-lg border-gray-300 text-[13px] dark:border-gray-700 dark:bg-gray-950"
                            />
                            <InputError :message="form.errors.footer_telepon" />
                        </div>
                        <div>
                            <label for="footer_website" class="text-xs font-medium text-gray-700 dark:text-gray-300"
                                >Website (opsional)</label
                            >
                            <input
                                id="footer_website"
                                v-model="form.footer_website"
                                type="url"
                                placeholder="https://contoh.ac.id"
                                class="mt-1.5 block w-full rounded-lg border-gray-300 text-[13px] dark:border-gray-700 dark:bg-gray-950"
                            />
                            <InputError :message="form.errors.footer_website" />
                        </div>
                    </div>
                    <div>
                        <label for="footer_maps" class="text-xs font-medium text-gray-700 dark:text-gray-300"
                            >URL Embed Google Maps (opsional)</label
                        >
                        <textarea
                            id="footer_maps"
                            v-model="form.footer_maps"
                            rows="2"
                            placeholder="https://www.google.com/maps/embed?pb=..."
                            class="mt-1.5 block w-full rounded-lg border-gray-300 text-[13px] dark:border-gray-700 dark:bg-gray-950"
                        />
                        <p class="mt-1 flex items-start gap-1 text-xs italic text-red-500 dark:text-red-400">
                            <span class="leading-none">*</span>
                            <span>
                                Google Maps → Share → Embed a map → salin alamat pada atribut <code>src</code>. Peta tidak tampil bila
                                kosong.
                            </span>
                        </p>
                        <InputError :message="form.errors.footer_maps" />
                    </div>
                    <div class="grid gap-5 md:grid-cols-2">
                        <div>
                            <label for="footer_link_jtik" class="text-xs font-medium text-gray-700 dark:text-gray-300">Tautan JTIK</label>
                            <input
                                id="footer_link_jtik"
                                v-model="form.footer_link_jtik"
                                type="url"
                                class="mt-1.5 block w-full rounded-lg border-gray-300 text-[13px] dark:border-gray-700 dark:bg-gray-950"
                            />
                            <InputError :message="form.errors.footer_link_jtik" />
                        </div>
                        <div>
                            <label for="footer_link_ft" class="text-xs font-medium text-gray-700 dark:text-gray-300"
                                >Tautan Fakultas Teknik</label
                            >
                            <input
                                id="footer_link_ft"
                                v-model="form.footer_link_ft"
                                type="url"
                                class="mt-1.5 block w-full rounded-lg border-gray-300 text-[13px] dark:border-gray-700 dark:bg-gray-950"
                            />
                            <InputError :message="form.errors.footer_link_ft" />
                        </div>
                        <div>
                            <label for="footer_link_unm" class="text-xs font-medium text-gray-700 dark:text-gray-300">Tautan UNM</label>
                            <input
                                id="footer_link_unm"
                                v-model="form.footer_link_unm"
                                type="url"
                                class="mt-1.5 block w-full rounded-lg border-gray-300 text-[13px] dark:border-gray-700 dark:bg-gray-950"
                            />
                            <InputError :message="form.errors.footer_link_unm" />
                        </div>
                        <div>
                            <label for="footer_instagram" class="text-xs font-medium text-gray-700 dark:text-gray-300"
                                >Instagram (opsional)</label
                            >
                            <input
                                id="footer_instagram"
                                v-model="form.footer_instagram"
                                type="url"
                                class="mt-1.5 block w-full rounded-lg border-gray-300 text-[13px] dark:border-gray-700 dark:bg-gray-950"
                            />
                            <InputError :message="form.errors.footer_instagram" />
                        </div>
                        <div>
                            <label for="footer_facebook" class="text-xs font-medium text-gray-700 dark:text-gray-300"
                                >Facebook (opsional)</label
                            >
                            <input
                                id="footer_facebook"
                                v-model="form.footer_facebook"
                                type="url"
                                class="mt-1.5 block w-full rounded-lg border-gray-300 text-[13px] dark:border-gray-700 dark:bg-gray-950"
                            />
                            <InputError :message="form.errors.footer_facebook" />
                        </div>
                        <div>
                            <label for="footer_youtube" class="text-xs font-medium text-gray-700 dark:text-gray-300"
                                >YouTube (opsional)</label
                            >
                            <input
                                id="footer_youtube"
                                v-model="form.footer_youtube"
                                type="url"
                                class="mt-1.5 block w-full rounded-lg border-gray-300 text-[13px] dark:border-gray-700 dark:bg-gray-950"
                            />
                            <InputError :message="form.errors.footer_youtube" />
                        </div>
                    </div>

                    <AuditLabel tipe="pengaturan_footer" :id="1" />
                </section>

                <div class="flex justify-end">
                    <PrimaryButton
                        :disabled="form.processing"
                        :show-icon="true"
                        class="bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] !text-white transition hover:brightness-110"
                    >
                        {{ form.processing ? "Menyimpan..." : "Simpan" }}
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </div>
</template>
