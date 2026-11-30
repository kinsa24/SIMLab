<script setup lang="ts">
import { computed } from "vue";
import AlertCard from "@/Components/Card/AlertCard.vue";

const props = defineProps<{
    isEditable: boolean;
}>();

// Kotak status berwarna (AlertCard): Draft = amber, Selesai = emerald — teks paragraf, bukan butir
const statusInfo = computed(() =>
    props.isEditable
        ? {
              variant: "amber-plain" as const,
              title: "Keterangan",
              text: "Hasil pencatatan stok fisik barang baru dan bekas disimpan sementara melalui Simpan Perubahan tanpa mengubah stok master. Setelah seluruh data dipastikan akurat, lakukan Finalisasi untuk menyelaraskan stok sistem dengan kondisi fisik dan mengunci data dari perubahan lebih lanjut.",
          }
        : {
              variant: "emerald-plain" as const,
              title: "Data terkunci",
              text: "Stok Opname ini telah berstatus final. Stok sistem barang baru dan stok bekas alat sudah disesuaikan dengan stok fisik, dan data dikunci secara permanen untuk menjaga keakuratan serta konsistensi catatan inventaris.",
          },
);
</script>

<template>
    <AlertCard :variant="statusInfo.variant" rounded="xl" padding="px-4 py-3" class="w-full text-xs">
        <p class="text-[13px] font-medium">{{ statusInfo.title }}</p>

        <p class="mt-1 leading-snug">{{ statusInfo.text }}</p>
    </AlertCard>
</template>
