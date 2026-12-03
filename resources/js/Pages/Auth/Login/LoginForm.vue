<script setup lang="ts">
import { computed, ref } from "vue";
import { Link } from "@inertiajs/vue3";
import { LogIn } from "lucide-vue-next";
import CountdownAlert from "@/Components/Alert/CountdownAlert.vue";
import CaptchaField from "@/Components/Captcha/CaptchaField.vue";
import type { useLogin } from "./composables/useLogin";

const props = defineProps<{
    form: ReturnType<typeof useLogin>["form"];
    captchaSrc: string;
    refreshCaptcha: () => void;
}>();

const emit = defineEmits<{
    (e: "submit"): void;
}>();

const showPassword = ref(false);

const isLockout = computed(() => /Terlalu banyak percobaan/.test(props.form.errors.identifier ?? ""));

// Registrasi mandiri bisa menahan login sampai email diverifikasi; tawarkan
// jalan pintas untuk mendaftar ulang (yang sekaligus mengirim ulang kode).
const emailBelumDiverifikasi = computed(() =>
    Object.values(props.form.errors).some(
        (message) => typeof message === "string" && /belum diverifikasi/i.test(message),
    ),
);

// Ringkasan error login ditampilkan dalam satu kotak di atas form,
// bukan lagi di bawah masing-masing input.
const loginErrors = computed(() => {
    const errors = props.form.errors;

    return [errors.identifier, errors.password, errors.captcha]
        .filter((message): message is string => Boolean(message))
        .filter((message) => !/Terlalu banyak percobaan/.test(message))
        .filter((message, index, semua) => semua.indexOf(message) === index);
});
</script>

<template>
    <form @submit.prevent="emit('submit')" class="relative space-y-4">
        <div role="status" class="rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-[13px] leading-relaxed text-amber-800">
            <p>
                Mahasiswa login menggunakan NIM dan Password. Jika NIM belum terdaftar, mahasiswa wajib melakukan registrasi terlebih
                dahulu. Dosen login menggunakan email yang telah didaftarkan oleh Admin Laboratorium.
            </p>
        </div>

        <!-- Hitung mundur lockout -->
        <CountdownAlert v-if="isLockout" :message="form.errors.identifier ?? ''" @expire="form.clearErrors('identifier')" />

        <!-- Ringkasan error login -->
        <div
            v-if="loginErrors.length"
            role="alert"
            class="flex items-start gap-2 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
        >
            <svg
                xmlns="http://www.w3.org/2000/svg"
                class="mt-0.5 h-4 w-4 shrink-0"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="1.8"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    d="M12 9v3.75m0 3.75h.008v.008H12v-.008zM10.34 3.94l-8.4 14.55A1.5 1.5 0 003.24 21h17.52a1.5 1.5 0 001.3-2.51l-8.4-14.55a1.5 1.5 0 00-2.6 0z"
                />
            </svg>
            <div class="space-y-0.5">
                <p v-for="message in loginErrors" :key="message">{{ message }}</p>
            </div>
        </div>

        <p v-if="emailBelumDiverifikasi" class="text-xs text-gray-500 sm:text-sm">
            Belum menerima kode?
            <Link href="/register" class="font-medium text-indigo-600 hover:text-indigo-500">Daftar ulang</Link>
            untuk mengirim ulang kode verifikasi.
        </p>

        <!-- NIM / Email -->
        <div class="relative">
            <p class="absolute -mt-3 ml-2 bg-white px-2 font-medium text-gray-600">NIM / Email</p>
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
                placeholder="Masukkan NIM / Email"
                :class="[
                    'block w-full rounded-md border bg-white py-3 pl-11 pr-4 text-[14px] text-gray-800 placeholder-gray-400 focus:outline-none',
                    form.errors.identifier ? 'border-red-400 focus:border-red-500' : 'border-gray-300 focus:border-[#395D93]',
                ]"
            />
        </div>

        <!-- Password -->
        <div class="relative">
            <p class="absolute -mt-3 ml-2 bg-white px-2 font-medium text-gray-600">Password</p>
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
            <input
                id="password"
                name="password"
                v-model="form.password"
                :type="showPassword ? 'text' : 'password'"
                autocomplete="current-password"
                placeholder="Masukkan password"
                :class="[
                    'block w-full rounded-md border bg-white py-3 pl-11 pr-12 text-[14px] text-gray-800 placeholder-gray-400 focus:outline-none',
                    form.errors.password ? 'border-red-400 focus:border-red-500' : 'border-gray-300 focus:border-[#395D93]',
                ]"
            />
            <button
                type="button"
                @click="showPassword = !showPassword"
                class="absolute right-0 top-0 flex h-[50px] items-center pr-4 text-gray-400 hover:text-gray-600"
                :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
            >
                <svg
                    v-if="!showPassword"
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
                        d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"
                    />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <svg
                    v-else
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
                        d="M3.98 8.223A10.477 10.477 0 001.934 12c1.292 4.338 5.31 7.5 10.066 7.5.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.5a10.522 10.522 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"
                    />
                </svg>
            </button>

            <div class="mt-0.1 text-right">
                <Link href="/lupa-password" class="text-xs font-medium text-indigo-600 hover:text-indigo-500"> Lupa Password? </Link>
            </div>
        </div>

        <!-- Captcha -->
        <div class="-mt-2">
            <CaptchaField v-model="form.captcha" :src="captchaSrc" @refresh="refreshCaptcha" />
        </div>

        <!-- Login -->
        <button
            type="submit"
            :disabled="form.processing"
            class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#2C4768] px-5 pb-3 pt-3 text-lg font-medium text-center text-white transition duration-200 hover:bg-[#16253C] disabled:cursor-not-allowed disabled:opacity-60"
        >
            <LogIn class="h-5 w-5 shrink-0" aria-hidden="true" />
            <span>{{ form.processing ? "Memproses..." : "Log in" }}</span>
        </button>

        <p class="!mt-2 text-center text-xs sm:text-sm text-gray-500">
            Belum punya akun?
            <Link href="/register" class="font-medium text-indigo-600 hover:text-indigo-500"> Registration </Link>
        </p>
    </form>
</template>
