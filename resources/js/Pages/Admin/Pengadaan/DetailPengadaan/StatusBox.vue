<script setup lang="ts">
import { computed } from "vue";
import AlertCard from "@/Components/Card/AlertCard.vue";
import type { Pengadaan } from "@/types/models";

const props = defineProps<{
    pengadaan: Pengadaan;
}>();

// Kotak status berwarna (AlertCard): Draft = amber, Selesai = emerald — teks paragraf, bukan butir
const statusInfo = computed(() =>
    props.pengadaan.status === "selesai"
        ? {
              variant: "emerald-plain" as const,
              title: "Data terkunci",
              text: "Pengadaan ini telah berstatus final. Penambahan stok sudah diterapkan ke inventaris, dan data dikunci secara permanen untuk menjaga keakuratan serta konsistensi catatan.",
          }
        : {
              variant: "amber-plain" as const,
              title: "Keterangan:",
              text: "Simpan Draft menyimpan perubahan secara sementara tanpa menambah stok inventaris. Simpan & Selesai hanya dipilih setelah seluruh data diperiksa, sebab tindakan ini akan menerapkan penambahan stok dan mengunci data secara permanen.",
          },
);
</script>

<template>
    <AlertCard :variant="statusInfo.variant" rounded="xl" padding="px-4 py-3" class="w-full text-xs">
        <p class="text-[13px] font-medium">{{ statusInfo.title }}</p>

        <p class="mt-1 leading-snug">{{ statusInfo.text }}</p>
    </AlertCard>
</template>
