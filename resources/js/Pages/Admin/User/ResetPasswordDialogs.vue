<script setup lang="ts">
import Modal from "@/Components/Modal/Modal.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import SecondaryButton from "@/Components/Button/SecondaryButton.vue";
import { Check, Copy } from "lucide-vue-next";
import type { User } from "@/types/models";

defineProps<{
    target: User | null;
    showConfirm: boolean;
    showResult: boolean;
    processing: boolean;
    password: string | null;
    copied: boolean;
}>();

const emit = defineEmits<{
    (e: "confirm"): void;
    (e: "cancel"): void;
    (e: "close"): void;
    (e: "copy"): void;
}>();
</script>

<template>
    <!-- Konfirmasi sebelum password diganti.
         Memakai Modal (bukan AlertDialog) agar dialog tetap terbuka
         selama request berjalan dan tidak tertutup otomatis. -->
    <Modal :open="showConfirm" max-width="max-w-md" @close="emit('cancel')">
        <h2 class="text-base font-semibold text-gray-900 sm:text-lg dark:text-gray-100">
            Reset password?
        </h2>

        <p class="mt-2 text-xs leading-relaxed text-gray-500 dark:text-gray-400">
            Password {{ target?.nama_lengkap ?? "" }} akan diganti dengan password sementara.
            Pastikan identitas pemilik akun sudah diverifikasi.
        </p>

        <div class="mt-5 flex justify-end gap-3">
            <SecondaryButton :disabled="processing" @click="emit('cancel')">Batal</SecondaryButton>

            <button
                type="button"
                :disabled="processing"
                class="inline-flex items-center justify-center rounded-md bg-red-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-50"
                @click="emit('confirm')"
            >
                {{ processing ? "Mereset..." : "Reset Password" }}
            </button>
        </div>
    </Modal>

    <!-- Hasil: password sementara hanya tampil sekali -->
    <Modal :open="showResult" max-width="max-w-md" @close="emit('close')">
        <h2 class="text-base font-semibold text-gray-900 sm:text-lg dark:text-gray-100">
            Password sementara
        </h2>

        <div
            class="mt-4 flex items-center gap-2 rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-900"
        >
            <code
                class="min-w-0 flex-1 truncate font-mono text-sm font-semibold tracking-wide text-gray-900 select-all dark:text-gray-100"
            >
                {{ password }}
            </code>

            <button
                type="button"
                class="inline-flex shrink-0 items-center gap-1.5 rounded-md border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:bg-gray-100 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800"
                @click="emit('copy')"
            >
                <component :is="copied ? Check : Copy" class="h-3.5 w-3.5" />
                {{ copied ? "Tersalin" : "Salin" }}
            </button>
        </div>

        <p class="mt-3 text-xs leading-relaxed text-gray-500 dark:text-gray-400">
            Berikan ke user. Password ini hanya tampil sekali dan user wajib menggantinya saat
            login berikutnya.
        </p>

        <div class="mt-5 flex justify-end">
            <PrimaryButton
                type="button"
                class="bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] !text-white transition hover:brightness-110"
                @click="emit('close')"
            >
                Tutup
            </PrimaryButton>
        </div>
    </Modal>
</template>
