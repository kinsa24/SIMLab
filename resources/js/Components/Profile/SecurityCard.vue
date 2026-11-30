<script setup lang="ts">
import { computed } from "vue";
import SurfaceCard from "@/Components/Card/SurfaceCard.vue";
import InnerCard from "@/Components/Card/InnerCard.vue";
import PasswordStrengthInput from "@/Components/Input/PasswordStrengthInput.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import SecondaryButton from "@/Components/Button/SecondaryButton.vue";
import InputLabel from "@/Components/Select/InputLabel.vue";
import InputError from "@/Components/Input/InputError.vue";
import { KeyRound } from "lucide-vue-next";
import type { useProfil } from "@/composables/useProfil";

const props = defineProps<{
    form: ReturnType<typeof useProfil>["form"];
    editingPassword: boolean;
    /** Dosen/laboran/admin dapat mengubah identitas login mereka. */
    bisaUbahIdentitas: boolean;
    /** Label kolom identitas: "Email Baru" / "Username Baru". */
    labelIdentitas: string;
    /** Pengingat password hanya tampil untuk mahasiswa. */
    tampilDeskripsiPassword: boolean;
}>();

defineEmits<{
    (e: "edit-password"): void;
    (e: "cancel"): void;
}>();

const passwordInput =
    "block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90";

const identityInput =
    "mt-1.5 block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90";

// Tombol simpan muncul saat mengubah password ATAU mengisi identitas baru.
const adaPerubahan = computed(
    () => props.editingPassword || props.form.identitas.trim() !== "",
);
</script>

<template>
    <SurfaceCard rounded="lg">
        <h3 class="text-xs sm:text-sm font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Security</h3>

        <div class="mt-4 space-y-4">
            <!-- Identitas login: Email (dosen) / Username (laboran & admin) -->
            <div v-if="bisaUbahIdentitas">
                <InputLabel for="identitas" :value="labelIdentitas" />
                <input
                    id="identitas"
                    v-model="form.identitas"
                    type="text"
                    autocomplete="off"
                    :placeholder="labelIdentitas"
                    :class="identityInput"
                />
                <p class="mt-1 text-xs text-[#013f9d] dark:text-[#02387e]">*Abaikan jika tidak ingin diubah</p>
                <InputError :message="form.errors.identitas" />
            </div>

            <!-- Password: terkunci sampai tombol ditekan -->
            <div
                v-if="!editingPassword"
                class="flex flex-col gap-3 sm:flex-row sm:items-center"
                :class="tampilDeskripsiPassword ? 'sm:justify-between' : 'sm:justify-end'"
            >
                <p v-if="tampilDeskripsiPassword" class="text-xs sm:text-sm text-gray-500 dark:text-gray-400">
                    Lindungi akunmu dengan password yang kuat. Ganti secara berkala.
                </p>
                <button
                    type="button"
                    @click="$emit('edit-password')"
                    class="inline-flex shrink-0 items-center gap-2 rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-100 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800"
                >
                    <KeyRound class="h-4 w-4" />
                    Ubah Password
                </button>
            </div>

            <InnerCard v-else variant="gray" class="space-y-4">
                <PasswordStrengthInput
                    id="current_password"
                    v-model="form.current_password"
                    label="Password Saat Ini"
                    placeholder="Masukkan password saat ini"
                    autocomplete="current-password"
                    autofocus
                    :show-strength="false"
                    :error="form.errors.current_password"
                    :input-class="passwordInput"
                />

                <PasswordStrengthInput
                    id="password"
                    v-model="form.password"
                    label="Password Baru"
                    placeholder="Minimal 8 karakter"
                    autocomplete="new-password"
                    hint="*Abaikan jika tidak ingin diubah"
                    hint-class="mt-1 text-xs text-[#013f9d] dark:text-[#02387e]"
                    :error="form.errors.password"
                    :input-class="passwordInput"
                />

                <PasswordStrengthInput
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    label="Konfirmasi Password Baru"
                    placeholder="Ulangi password baru"
                    autocomplete="new-password"
                    :show-strength="false"
                    :error="form.errors.password_confirmation"
                    :input-class="passwordInput"
                />
            </InnerCard>
        </div>

        <div v-if="adaPerubahan" class="mt-6 flex justify-end gap-3">
            <SecondaryButton @click="$emit('cancel')"> Batal </SecondaryButton>

            <PrimaryButton
                :disabled="form.processing"
                :show-icon="true"
                class="bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] !text-white transition hover:brightness-110"
            >
                {{ form.processing ? "Menyimpan..." : "Update" }}
            </PrimaryButton>
        </div>
    </SurfaceCard>
</template>
