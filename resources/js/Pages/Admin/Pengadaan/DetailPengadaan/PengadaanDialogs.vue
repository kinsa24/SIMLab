<script setup lang="ts">
import ConfirmDialog from "@/Components/Modal/ConfirmDialog.vue";

defineProps<{
    openDraft: boolean;
    openSave: boolean;
    openLeave: boolean;
    hasChanges: boolean;
}>();

const emit = defineEmits<{
    (e: "update:openDraft", value: boolean): void;
    (e: "update:openSave", value: boolean): void;
    (e: "update:openLeave", value: boolean): void;
    (e: "confirmDraft"): void;
    (e: "confirmSave"): void;
    (e: "confirmLeave"): void;
    (e: "cancelLeave"): void;
}>();
</script>

<template>
    <!-- Dialog Konfirmasi Simpan Draft -->
    <ConfirmDialog
        :open="openDraft"
        title="Simpan sebagai draft?"
        description="Seluruh item pada tabel akan disimpan sementara. Pengadaan tetap berstatus draft, stok belum bertambah, dan masih bisa diedit kembali. Lanjutkan?"
        confirm-label="Ya, Simpan Draft"
        :show-save-icon="true"
        @update:open="emit('update:openDraft', $event)"
        @confirm="emit('confirmDraft')"
    />

    <!-- Dialog Konfirmasi Simpan & Selesai -->
    <ConfirmDialog
        :open="openSave"
        title="Simpan & Selesaikan?"
        description="Seluruh item pada tabel akan disimpan, stok barang bertambah, dan pengadaan dikunci permanen (tidak bisa diedit atau dihapus lagi). Anda akan diarahkan ke halaman utama pengadaan. Lanjutkan?"
        confirm-label="Ya, Simpan & Selesai"
        :show-save-icon="true"
        @update:open="emit('update:openSave', $event)"
        @confirm="emit('confirmSave')"
    />

    <!-- Dialog Konfirmasi Keluar -->
    <ConfirmDialog
        :open="openLeave"
        title="Keluar dari halaman?"
        :description="
            hasChanges
                ? 'Item pengadaan yang belum disimpan akan hilang. Yakin ingin meninggalkan halaman ini?'
                : 'Yakin ingin meninggalkan halaman ini?'
        "
        confirm-label="Ya, Keluar"
        @update:open="emit('update:openLeave', $event)"
        @confirm="emit('confirmLeave')"
        @cancel="emit('cancelLeave')"
    />
</template>
