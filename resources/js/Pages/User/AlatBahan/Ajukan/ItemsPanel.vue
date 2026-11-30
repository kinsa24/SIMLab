<script setup lang="ts">
import NumberStepper from "@/Components/Input/NumberStepper.vue";
import { PackageOpen } from "lucide-vue-next";
import type { CartItem } from "../composables/useKeranjang";

defineProps<{
    items: CartItem[];
}>();

const emit = defineEmits<{
    (e: "remove", barangId: number): void;
    (e: "jumlah", barangId: number, jumlah: number): void;
}>();
</script>

<template>
    <section
        class="flex min-w-0 flex-col rounded-xl border border-border bg-card"
        aria-label="Barang yang diajukan"
    >
        <header class="flex items-center justify-between gap-3 border-b border-border px-4 py-3">
            <h2 class="text-sm font-semibold text-foreground">List Barang</h2>
            <!-- <span class="text-xs tabular-nums text-muted-foreground">{{ items.length }} barang</span> -->
        </header>

        <!-- Keadaan kosong: keranjang belum berisi barang -->
        <div
            v-if="items.length === 0"
            class="flex flex-col items-center gap-2 px-4 py-16 text-center"
        >
            <PackageOpen class="h-8 w-8 text-muted-foreground" aria-hidden="true" />
            <p class="text-xs text-muted-foreground">Belum ada barang dipilih.</p>
        </div>

        <div v-else class="space-y-2.5 p-3 sm:p-4">
            <div
                v-for="item in items"
                :key="item.barang_id"
                class="flex items-center justify-between gap-3 rounded-xl border border-border p-3"
            >
                <div class="min-w-0">
                    <p class="break-words text-sm font-medium leading-snug text-foreground">
                        {{ item.nama_barang }}
                    </p>
                    <p class="mt-0.5 flex flex-wrap gap-x-2 text-xs text-muted-foreground">
                        <span>{{ item.kode_barang }}</span>
                        <span>{{ item.jenis_barang || "-" }}</span>
                    </p>
                    <span
                        class="mt-1.5 inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium tabular-nums"
                        :class="
                            item.stok > 0
                                ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400'
                                : 'bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-400'
                        "
                    >
                        {{ item.stok > 0 ? `Tersedia ${item.stok} ${item.satuan}` : "Tidak tersedia" }}
                    </span>
                </div>

                <div class="flex shrink-0 items-center">
                    <NumberStepper
                        :id="`jumlah-${item.barang_id}`"
                        :name="`jumlah-${item.barang_id}`"
                        :model-value="item.jumlah"
                        :min="1"
                        :max="item.stok"
                        :width="76"
                        decrease-label="Kurangi jumlah"
                        increase-label="Tambah jumlah"
                        remove-at-min
                        remove-label="Hapus barang"
                        @update:model-value="emit('jumlah', item.barang_id, Number($event) || 0)"
                        @remove="emit('remove', item.barang_id)"
                    />
                </div>
            </div>
        </div>
    </section>
</template>
