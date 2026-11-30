<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from "vue";
import SearchEmptyState from "@/Components/Card/SearchEmptyState.vue";
import BarangImage from "@/Components/Image/BarangImage.vue";
import { Plus, X } from "lucide-vue-next";
import type { Barang } from "@/types/models";

defineProps<{
    items: Barang[];
    empty: boolean;
    adaDiKeranjang: (id: number) => boolean;
}>();

const emit = defineEmits<{
    (e: "detail", barang: Barang): void;
    (e: "add", barang: Barang): void;
    (e: "remove", barang: Barang): void;
}>();

const itemTitle = (b: Barang) => (b.stok <= 0 ? "Stok tidak tersedia" : "Tambah");

const meta = (b: Barang) => [b.kode_barang, b.jenis?.nama_jenis].filter(Boolean).join(" · ");

const statusClass = (stok: number) =>
    stok > 0
        ? "bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400"
        : "bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-400";

// Pratinjau gambar penuh
const preview = ref<{ src: string; alt: string } | null>(null);

const openPreview = (b: Barang) => {
    if (!b.url_gambar) return;
    preview.value = { src: b.url_gambar, alt: `Gambar ${b.nama_barang}` };
};

const closePreview = () => {
    preview.value = null;
};

const onKeydown = (e: KeyboardEvent) => {
    if (e.key === "Escape") closePreview();
};

// Listener Esc dan kunci scroll hanya aktif saat pratinjau terbuka.
watch(preview, (val) => {
    if (typeof document === "undefined") return;
    if (val) {
        document.addEventListener("keydown", onKeydown);
        document.body.style.overflow = "hidden";
    } else {
        document.removeEventListener("keydown", onKeydown);
        document.body.style.overflow = "";
    }
});

onBeforeUnmount(() => {
    if (typeof document === "undefined") return;
    document.removeEventListener("keydown", onKeydown);
    document.body.style.overflow = "";
});
</script>

<template>
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <article
            v-for="b in items"
            :key="b.id"
            class="flex h-full min-w-0 flex-col overflow-hidden rounded-lg border border-border bg-card transition-colors hover:border-foreground/25"
        >
            <button
                type="button"
                class="block w-full border-b border-border text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ring"
                :class="b.url_gambar ? 'cursor-zoom-in' : 'cursor-default'"
                :disabled="!b.url_gambar"
                :aria-label="`Lihat gambar ${b.nama_barang}`"
                @click="openPreview(b)"
            >
                <BarangImage :src="b.url_gambar" :alt="`Gambar ${b.nama_barang}`">
                    <span
                        class="absolute right-2 top-2 inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium"
                        :class="statusClass(b.stok)"
                    >
                        {{ b.stok > 0 ? "Stok Tersedia" : "Stok Tidak Tersedia" }}
                    </span>
                </BarangImage>
            </button>

            <div class="flex min-w-0 flex-1 flex-col px-4 py-3">
                <p v-if="b.kategori?.nama_kategori" class="truncate text-xs text-muted-foreground">
                    {{ b.kategori.nama_kategori }}
                </p>

                <h2 class="line-clamp-2 break-words text-sm font-semibold leading-snug text-foreground">
                    {{ b.nama_barang }}
                </h2>

                <p v-if="meta(b)" class="mt-1 truncate text-xs tabular-nums text-muted-foreground">
                    {{ meta(b) }}
                </p>

                <div class="mt-auto flex items-center gap-2 pt-3">
                    <button
                        type="button"
                        title="Detail"
                        class="inline-flex h-8 items-center rounded-md border border-input px-3 text-xs font-medium text-foreground transition-colors hover:bg-muted"
                        @click="emit('detail', b)"
                    >
                        Detail
                    </button>

                    <button
                        v-if="adaDiKeranjang(b.id)"
                        type="button"
                        title="Batalkan pilihan"
                        class="inline-flex h-8 flex-1 items-center justify-center gap-1.5 rounded-md border border-input bg-muted px-3 text-xs font-medium text-foreground transition-colors hover:bg-muted/70"
                        @click="emit('remove', b)"
                    >
                        <X class="h-3.5 w-3.5" aria-hidden="true" />
                        Batal
                    </button>

                    <button
                        v-else
                        type="button"
                        :disabled="b.stok <= 0"
                        :title="itemTitle(b)"
                        class="inline-flex h-8 flex-1 items-center justify-center gap-1.5 rounded-md !bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] px-3 text-xs font-medium !text-white transition hover:brightness-110 disabled:cursor-not-allowed disabled:![background-image:none] disabled:!bg-muted disabled:!text-muted-foreground"
                        @click="emit('add', b)"
                    >
                        <Plus class="h-3.5 w-3.5" aria-hidden="true" />
                        Tambah
                    </button>
                </div>
            </div>
        </article>

        <SearchEmptyState v-if="empty" class="col-span-full py-10" message="Tidak ada barang yang cocok." />
    </div>

    <!-- Pratinjau gambar penuh: latar blur dari gambar yang sama, klik di mana saja untuk menutup -->
    <Teleport to="body">
        <Transition
            enter-active-class="transition-opacity duration-200 ease-out [&>img:last-child]:transition-transform [&>img:last-child]:duration-200"
            leave-active-class="transition-opacity duration-200 ease-in [&>img:last-child]:transition-transform [&>img:last-child]:duration-200"
            enter-from-class="opacity-0 [&>img:last-child]:scale-95"
            leave-to-class="opacity-0 [&>img:last-child]:scale-95"
        >
            <div
                v-if="preview"
                class="fixed inset-0 z-[70] flex cursor-zoom-out items-center justify-center overflow-hidden bg-black/80 p-4 sm:p-8"
                role="dialog"
                aria-modal="true"
                :aria-label="preview.alt"
                @click="closePreview"
            >
                <img
                    :src="preview.src"
                    alt=""
                    aria-hidden="true"
                    class="pointer-events-none absolute inset-0 h-full w-full scale-125 object-cover opacity-50 blur-3xl"
                />

                <img
                    :src="preview.src"
                    :alt="preview.alt"
                    class="relative h-auto max-h-[85dvh] w-auto max-w-full rounded-xl object-contain shadow-2xl"
                />
            </div>
        </Transition>
    </Teleport>
</template>
