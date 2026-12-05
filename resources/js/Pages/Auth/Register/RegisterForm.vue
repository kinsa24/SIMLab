<script setup lang="ts">
import { computed } from "vue";
import { UserPlus } from "lucide-vue-next";
import CountdownAlert from "@/Components/Alert/CountdownAlert.vue";
import CaptchaField from "@/Components/Captcha/CaptchaField.vue";
import InputError from "@/Components/Input/InputError.vue";
import PasswordStrengthInput from "@/Components/Input/PasswordStrengthInput.vue";
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectLabel,
    SelectTrigger,
    SelectValue,
} from "@/Components/Select";
import type { useRegister } from "./composables/useRegister";

const props = defineProps<{
    form: ReturnType<typeof useRegister>["form"];
    prodis: Record<string, string>;
    jurusan: string;
    captchaSrc: string;
    refreshCaptcha: () => void;
}>();

const emit = defineEmits<{
    (e: "submit"): void;
}>();

const isLockout = computed(() =>
    /Terlalu banyak percobaan/.test(props.form.errors.identifier ?? ""),
);
</script>

<template>
    <form @submit.prevent="emit('submit')" class="space-y-6">
        <!-- Hitung mundur lockout -->
        <CountdownAlert
            v-if="isLockout"
            :message="form.errors.identifier ?? ''"
            @expire="form.clearErrors('identifier')"
        />

        <!-- NIM -->
        <div class="relative">
            <p class="absolute -mt-3 ml-2 bg-white px-2 font-medium text-gray-600">NIM</p>
            <span class="pointer-events-none absolute left-3 top-0 flex h-[50px] items-center text-gray-400">
                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    class="h-5 w-5"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    stroke-width="1.8"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"
                    />
                </svg>
            </span>
            <input
                id="identifier"
                name="identifier"
                v-model="form.identifier"
                type="text"
                autocomplete="username"
                autofocus
                placeholder="Masukkan NIM"
                class="block w-full rounded-md border border-gray-300 bg-white py-3 pl-11 pr-4 text-[14px] text-gray-800 placeholder-gray-400 focus:border-[#395D93] focus:outline-none"
            />
            <InputError v-if="!isLockout" :message="form.errors.identifier" />
        </div>

        <!-- Nama Lengkap -->
        <div class="relative">
            <p class="absolute -mt-3 ml-2 bg-white px-2 font-medium text-gray-600">Nama Lengkap</p>
            <span class="pointer-events-none absolute left-3 top-0 flex h-[50px] items-center text-gray-400">
                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    class="h-5 w-5"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    stroke-width="1.8"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"
                    />
                </svg>
            </span>
            <input
                id="nama_lengkap"
                name="nama_lengkap"
                v-model="form.nama_lengkap"
                type="text"
                autocomplete="name"
                placeholder="Masukkan nama lengkap"
                class="block w-full rounded-md border border-gray-300 bg-white py-3 pl-11 pr-4 text-[14px] text-gray-800 placeholder-gray-400 focus:border-[#395D93] focus:outline-none"
            />
            <InputError :message="form.errors.nama_lengkap" />
        </div>

        <!-- Email -->
        <div class="relative">
            <p class="absolute -mt-3 ml-2 z-10 bg-white px-2 font-medium text-gray-600">Email</p>
            <span class="pointer-events-none absolute left-3 top-0 flex h-[50px] items-center text-gray-400">
                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    class="h-5 w-5"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    stroke-width="1.8"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"
                    />
                </svg>
            </span>
            <input
                id="email"
                name="email"
                v-model="form.email"
                type="email"
                autocomplete="email"
                placeholder="Masukkan email"
                class="block w-full rounded-md border border-gray-300 bg-white py-3 pl-11 pr-4 text-[14px] text-gray-800 placeholder-gray-400 focus:border-[#395D93] focus:outline-none"
            />
            <InputError :message="form.errors.email" />
            <p class="mt-1.5 text-xs text-gray-500">*Gunakan email aktif karena akan diverifikasi</p>
        </div>

        <!-- Prodi -->
        <div class="relative">
            <p class="absolute -mt-3 ml-2 z-10 bg-white px-2 font-medium text-gray-600">Prodi</p>
            <Select v-model="form.prodi">
                <SelectTrigger
                    id="prodi"
                    :class="[
                        'h-[50px] rounded-md border-gray-300 bg-white px-4 py-3 text-[14px] focus:border-[#395D93] focus:outline-none lg:h-[50px]',
                        form.prodi ? 'text-gray-800' : 'text-gray-400',
                    ]"
                >
                    <SelectValue placeholder="Pilih prodi" />
                </SelectTrigger>
                <SelectContent>
                    <SelectGroup>
                        <SelectLabel class="px-3 py-1.5 font-semibold text-gray-800">
                            {{ props.jurusan }}
                        </SelectLabel>
                        <SelectItem v-for="(nama, kode) in props.prodis" :key="kode" :value="kode">
                            {{ nama }}
                        </SelectItem>
                    </SelectGroup>
                </SelectContent>
            </Select>
            <InputError :message="form.errors.prodi" />
        </div>

        <!-- Password -->
        <PasswordStrengthInput
            id="password"
            v-model="form.password"
            label="Password"
            placeholder="Masukkan password"
            autocomplete="new-password"
            floating-label
            :error="form.errors.password"
            :input-class="'block w-full rounded-md border border-gray-300 bg-white py-3 pl-11 text-[14px] text-gray-800 placeholder-gray-400 focus:border-[#395D93] focus:outline-none'"
        >
            <template #icon>
                <span class="pointer-events-none absolute left-3 top-0 flex h-[50px] items-center text-gray-400">
                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        class="h-5 w-5"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="1.8"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"
                        />
                    </svg>
                </span>
            </template>
        </PasswordStrengthInput>

        <!-- Konfirmasi Password -->
        <PasswordStrengthInput
            id="password_confirmation"
            v-model="form.password_confirmation"
            label="Konfirmasi Password"
            placeholder="Ulangi password"
            autocomplete="new-password"
            floating-label
            :show-strength="false"
            :error="form.errors.password_confirmation"
            :input-class="'block w-full rounded-md border border-gray-300 bg-white py-3 pl-11 text-[14px] text-gray-800 placeholder-gray-400 focus:border-[#395D93] focus:outline-none'"
        >
            <template #icon>
                <span class="pointer-events-none absolute left-3 top-0 flex h-[50px] items-center text-gray-400">
                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        class="h-5 w-5"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="1.8"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"
                        />
                    </svg>
                </span>
            </template>
        </PasswordStrengthInput>

        <!-- Captcha -->
        <CaptchaField
            v-model="form.captcha"
            :src="captchaSrc"
            :error="form.errors.captcha"
            @refresh="refreshCaptcha"
        />

        <!-- Submit -->
        <button
            type="submit"
            :disabled="form.processing"
            class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#2C4768] px-5 pb-3 pt-3 text-lg font-medium text-center text-white transition duration-200 hover:bg-[#16253C] disabled:cursor-not-allowed disabled:opacity-60"
        >
            <UserPlus class="h-5 w-5 shrink-0" aria-hidden="true" />
            <span>{{ form.processing ? "Memproses..." : "Registrasi" }}</span>
        </button>
    </form>
</template>
