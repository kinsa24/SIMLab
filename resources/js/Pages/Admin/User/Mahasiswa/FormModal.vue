<script setup lang="ts">
import { ref, watch } from "vue";
import type { InertiaForm } from "@inertiajs/vue3";
import Modal from "@/Components/Modal/Modal.vue";
import TextInput from "@/Components/Input/TextInput.vue";
import InputLabel from "@/Components/Select/InputLabel.vue";
import InputError from "@/Components/Input/InputError.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import SecondaryButton from "@/Components/Button/SecondaryButton.vue";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/Components/Select";
import { Eye, EyeOff } from "lucide-vue-next";
import type { User } from "@/types/models";
import type { MahasiswaUserForm } from "./composables/useUserMahasiswa";

const props = defineProps<{
    open: boolean;
    mode: "create" | "edit";
    form: InertiaForm<MahasiswaUserForm>;
    /** Baris yang sedang diedit; kosong saat mode tambah. */
    editing?: User | null;
    prodis: string[];
}>();

const emit = defineEmits<{
    (e: "close"): void;
    (e: "submit"): void;
}>();

const showPassword = ref(false);
const showPasswordConfirmation = ref(false);

// Reset visibilitas sandi setiap modal ditutup (perilaku sama seperti sebelumnya).
watch(
    () => props.open,
    (open) => {
        if (!open) {
            showPassword.value = false;
            showPasswordConfirmation.value = false;
        }
    },
);
</script>

<template>
    <Modal :open="open" @close="emit('close')">
        <!-- Wadah pembatas lebar: isi form tidak akan lebih lebar dari max-w-xl -->
        <div class="mx-auto w-full max-w-xl">
            <h2 class="text-base sm:text-lg font-semibold text-gray-900 dark:text-gray-100">
                {{ mode === "create" ? "Tambah Mahasiswa" : "Edit Mahasiswa" }}
            </h2>

            <form @submit.prevent="emit('submit')" class="mt-4 space-y-4 text-xs">
                <div>
                    <InputLabel for="identifier" value="NIM" required />
                    <TextInput id="identifier" v-model="form.identifier" type="text" class="mt-1.5 block w-full text-xs" autofocus />
                    <InputError :message="form.errors.identifier" />
                </div>

                <div>
                    <InputLabel for="nama_lengkap" value="Nama Lengkap" required />
                    <TextInput id="nama_lengkap" v-model="form.nama_lengkap" type="text" class="mt-1.5 block w-full text-xs" />
                    <InputError :message="form.errors.nama_lengkap" />
                </div>

                <div>
                    <InputLabel for="prodi" value="Prodi" required />
                    <Select v-model="form.prodi">
                        <SelectTrigger id="prodi" class="mt-1.5 text-xs">
                            <SelectValue placeholder="Pilih prodi" />
                        </SelectTrigger>
                        <SelectContent class="text-xs">
                            <SelectItem v-for="prodi in prodis" :key="prodi" :value="prodi">
                                {{ prodi }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.prodi" />
                </div>

                <div>
                    <InputLabel for="email" value="Email" :required="mode === 'create'" />
                    <TextInput
                        id="email"
                        v-model="form.email"
                        type="email"
                        class="mt-1.5 block w-full text-xs"
                        placeholder="contoh@email.com"
                    />
                    <InputError :message="form.errors.email" />
                </div>

                <!-- Password & Konfirmasi: sejajar kiri-kanan -->
                <div v-if="mode === 'create'" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel for="password" value="Password" required />
                        <div class="relative mt-1.5">
                            <TextInput
                                id="password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                class="block w-full pr-9 text-xs"
                                autocomplete="new-password"
                            />
                            <button
                                type="button"
                                class="absolute inset-y-0 right-0 flex w-9 items-center justify-center text-gray-400 transition-colors hover:text-gray-700 focus:z-10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#395D93] dark:hover:text-gray-200"
                                :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                                :aria-pressed="showPassword"
                                @click="showPassword = !showPassword"
                            >
                                <EyeOff v-if="showPassword" :size="16" :stroke-width="2" aria-hidden="true" />
                                <Eye v-else :size="16" :stroke-width="2" aria-hidden="true" />
                            </button>
                        </div>
                        <InputError :message="form.errors.password" />
                    </div>

                    <div>
                        <InputLabel for="password_confirmation" value="Konfirmasi Password" required />
                        <div class="relative mt-1.5">
                            <TextInput
                                id="password_confirmation"
                                v-model="form.password_confirmation"
                                :type="showPasswordConfirmation ? 'text' : 'password'"
                                class="block w-full pr-9 text-xs"
                                autocomplete="new-password"
                            />
                            <button
                                type="button"
                                class="absolute inset-y-0 right-0 flex w-9 items-center justify-center text-gray-400 transition-colors hover:text-gray-700 focus:z-10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#395D93] dark:hover:text-gray-200"
                                :aria-label="showPasswordConfirmation ? 'Sembunyikan password' : 'Tampilkan password'"
                                :aria-pressed="showPasswordConfirmation"
                                @click="showPasswordConfirmation = !showPasswordConfirmation"
                            >
                                <EyeOff v-if="showPasswordConfirmation" :size="16" :stroke-width="2" aria-hidden="true" />
                                <Eye v-else :size="16" :stroke-width="2" aria-hidden="true" />
                            </button>
                        </div>
                        <InputError :message="form.errors.password_confirmation" />
                    </div>
                </div>

                <p v-else class="text-xs italic text-red-600 dark:text-red-400">
                    <span aria-hidden="true">*</span> Password tidak dapat diubah di halaman ini.
                    Gunakan aksi <span class="font-medium">Reset Password</span> pada menu untuk
                    membuat password sementara.
                </p>

                <!-- no_hp & alamat milik mahasiswa (input sendiri saat finalisasi
                     surat bebas lab): admin tidak mengedit, hanya dipantau -->
                <template v-if="editing?.surat_bebas_lab_exists">
                    <div class="rounded-lg border border-gray-200 p-3 dark:border-gray-800">
                        <p class="mb-3 text-xs text-gray-500 dark:text-gray-400">
                            Diisi mahasiswa sendiri saat finalisasi surat bebas lab.
                        </p>
                        <div class="space-y-3">
                            <div>
                                <InputLabel for="no_hp_readonly" value="Kontak" />
                                <TextInput
                                    id="no_hp_readonly"
                                    :value="editing.no_hp ?? '-'"
                                    type="text"
                                    class="mt-1.5 block w-full text-xs opacity-70"
                                    disabled
                                />
                            </div>
                            <div>
                                <InputLabel for="alamat_readonly" value="Alamat" />
                                <textarea
                                    id="alamat_readonly"
                                    :value="editing.alamat ?? '-'"
                                    rows="2"
                                    class="mt-1.5 block w-full resize-none rounded-md border-gray-300 text-xs opacity-70 shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                                    disabled
                                />
                            </div>
                        </div>
                    </div>
                </template>

                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton
                        class="bg-gray-200 hover:!bg-red-500/10 hover:!text-red-600 dark:bg-gray-800 dark:hover:!bg-red-500/15 dark:hover:!text-red-400"
                        @click="emit('close')"
                        >Batal</SecondaryButton
                    >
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
    </Modal>
</template>