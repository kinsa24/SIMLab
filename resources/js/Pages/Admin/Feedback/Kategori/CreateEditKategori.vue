<script setup lang="ts">
import Modal from "@/Components/Modal/Modal.vue";
import InputLabel from "@/Components/Select/InputLabel.vue";
import InputError from "@/Components/Input/InputError.vue";
import TextInput from "@/Components/Input/TextInput.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import SecondaryButton from "@/Components/Button/SecondaryButton.vue";
import AuditLabel from "@/Components/Audit/AuditLabel.vue";
import type { useFeedbackKategori } from "../composables/useFeedbackKategori";
import type { FeedbackKategori } from "@/types/models";

defineProps<{
    open: boolean;
    editing: FeedbackKategori | null;
    form: ReturnType<typeof useFeedbackKategori>["kategoriForm"];
}>();

const emit = defineEmits<{
    (e: "close"): void;
    (e: "submit"): void;
}>();
</script>

<template>
    <Modal :open="open" @close="emit('close')">
        <h2 class="mb-4 text-base font-semibold text-gray-900 dark:text-gray-100 sm:text-lg">
            {{ editing ? "Edit Kategori" : "Tambah Kategori" }}
        </h2>

        <form @submit.prevent="emit('submit')" class="space-y-4">
            <div>
                <InputLabel for="nama" value="Nama Kategori" required />
                <TextInput
                    id="nama"
                    v-model="form.nama"
                    type="text"
                    class="mt-1.5 block w-full text-[13px]"
                    placeholder="Contoh: Pelayanan admin laboratorium"
                />
                <InputError :message="form.errors.nama" />
            </div>

            <div>
                <InputLabel for="pesan" value="Pesan Panduan" />
                <textarea
                    id="pesan"
                    v-model="form.pesan"
                    rows="3"
                    maxlength="500"
                    class="mt-1.5 block w-full resize-none rounded-lg border border-input bg-muted px-3 py-2 text-sm text-foreground transition-colors placeholder:text-muted-foreground focus:border-primary focus:outline-none focus:ring-0"
                    placeholder="Opsional. Pesan ini tampil di kotak panduan user saat kategori ini dipilih."
                />
                <InputError :message="form.errors.pesan" />
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <SecondaryButton
                    class="bg-gray-200 hover:!bg-red-500/10 hover:!text-red-600 dark:bg-gray-800 dark:hover:!bg-red-500/15 dark:hover:!text-red-400"
                    @click="emit('close')"
                >
                    Batal
                </SecondaryButton>
                <PrimaryButton
                    :disabled="form.processing"
                    :show-icon="true"
                    class="bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] !text-white transition hover:brightness-110"
                >
                    {{ form.processing ? "Menyimpan..." : "Simpan" }}
                </PrimaryButton>
            </div>
        </form>

        <AuditLabel tipe="feedback_kategoris" :id="editing?.id" />
    </Modal>
</template>
