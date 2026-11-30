<script setup lang="ts">
import Modal from "@/Components/Modal/Modal.vue";
import { X } from "lucide-vue-next";
import type { Barang } from "@/types/models";

defineProps<{
    open: boolean;
    barang: Barang | null;
}>();

const emit = defineEmits<{
    (e: "update:open", value: boolean): void;
}>();

const close = () => emit("update:open", false);
</script>

<template>
    <Modal
        :open="open && !!barang"
        max-width="max-w-lg"
        panel-class="overflow-hidden rounded-xl border border-border bg-card shadow-xl"
        body-class="p-0"
        @close="close"
    >
        <template v-if="barang">
            <!-- Header -->
            <div class="flex items-start justify-between gap-4 bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] px-5 py-4">
                <div class="min-w-0">
                    <h2 class="break-words text-base font-semibold leading-snug text-white">
                        {{ barang.nama_barang }}
                    </h2>
                    <p v-if="barang.kode_barang" class="mt-1 font-mono text-xs text-white/70">
                        {{ barang.kode_barang }}
                    </p>
                </div>

                <button
                    type="button"
                    aria-label="Tutup"
                    class="-mr-1.5 -mt-1 shrink-0 rounded-md p-1.5 text-white/80 transition-colors hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/60"
                    @click="close"
                >
                    <X class="h-4 w-4" aria-hidden="true" />
                </button>
            </div>

            <!-- Informasi -->
            <dl class="divide-y divide-border">
                <div class="flex items-baseline justify-between gap-4 px-5 py-2.5">
                    <dt class="text-xs text-muted-foreground">Kategori</dt>
                    <dd class="min-w-0 text-right text-xs font-medium text-foreground">
                        {{ barang.kategori?.nama_kategori || "-" }}
                    </dd>
                </div>

                <div class="flex items-baseline justify-between gap-4 px-5 py-2.5">
                    <dt class="text-xs text-muted-foreground">Jenis</dt>
                    <dd class="min-w-0 text-right text-xs font-medium text-foreground">
                        {{ barang.jenis?.nama_jenis || "-" }}
                    </dd>
                </div>

                <div class="flex items-baseline justify-between gap-4 px-5 py-2.5">
                    <dt class="text-xs text-muted-foreground">Status</dt>
                    <dd
                        class="min-w-0 text-right text-xs font-medium tabular-nums"
                        :class="
                            barang.stok > 0
                                ? 'text-emerald-600 dark:text-emerald-400'
                                : 'text-red-600 dark:text-red-400'
                        "
                    >
                        {{
                            barang.stok > 0
                                ? `${barang.stok} ${barang.satuan?.nama_satuan ?? ""}`.trim()
                                : "Stok tidak tersedia"
                        }}
                    </dd>
                </div>

                <div class="px-5 py-3">
                    <dt class="text-xs text-muted-foreground">Spesifikasi</dt>
                    <dd class="mt-1.5 break-words text-xs leading-relaxed text-foreground">
                        {{ barang.spesifikasi || "-" }}
                    </dd>
                </div>
            </dl>
        </template>
    </Modal>
</template>
