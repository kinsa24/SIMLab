<script setup lang="ts">
import { computed, watch } from "vue";
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import LogoSimLab from "@/Components/Icons/LogoSimLab.vue";
import Sonner from "@/Components/ui/sonner/Sonner.vue";
import { useFlashToasts } from "@/composables/useFlashToasts";
import { useHitungMundur } from "@/composables/useHitungMundur";
import InputError from "@/Components/Input/InputError.vue";
import AuthHero from "@/Components/Hero/AuthHero.vue";

const props = withDefaults(
    defineProps<{
        email: string;
        expiresIn: number;
        resendIn: number;
        serverNow: string;
        konteks?: "reset_password" | "verifikasi_email";
    }>(),
    {
        konteks: "reset_password",
    },
);

useFlashToasts();

// Halaman ini dipakai dua alur: verifikasi OTP lupa password dan verifikasi
// email registrasi. Teks dan endpoint ditentukan oleh `konteks`.
const isVerifikasiEmail = computed(() => props.konteks === "verifikasi_email");
const judulHalaman = computed(() => (isVerifikasiEmail.value ? "Verifikasi Email" : "Verifikasi OTP"));
const heading = computed(() => (isVerifikasiEmail.value ? "Verifikasi Email." : "Verifikasi OTP."));
const submitUrl = computed(() => (isVerifikasiEmail.value ? "/verifikasi-email" : "/verifikasi-otp"));
const resendUrl = computed(() =>
    isVerifikasiEmail.value ? "/kirim-ulang-verifikasi-email" : "/kirim-ulang-otp",
);
const backUrl = computed(() => (isVerifikasiEmail.value ? "/register" : "/lupa-password"));
const backLabel = computed(() => (isVerifikasiEmail.value ? "Daftar ulang" : "Ulangi"));
const tombolVerifikasi = computed(() => (isVerifikasiEmail.value ? "Verifikasi Email" : "Verifikasi"));

const form = useForm({ otp: "" });

const { aktif: berlakuAktif, teks: berlakuTeks, mulai: mulaiBerlaku } = useHitungMundur();
const { aktif: jedaAktif, teks: jedaTeks, mulai: mulaiJeda } = useHitungMundur();

const kodeKedaluwarsa = computed(() => !berlakuAktif.value);

// Props berubah setiap Inertia memuat ulang halaman (mis. setelah kirim ulang),
// jadi hitung mundur selalu dimulai dari deadline yang baru.
watch(
    () => [props.expiresIn, props.resendIn] as const,
    ([expiresIn, resendIn]) => {
        mulaiBerlaku(expiresIn, props.serverNow);
        mulaiJeda(resendIn, props.serverNow);
    },
    { immediate: true },
);

const submit = (): void => {
    form.post(submitUrl.value, { preserveScroll: true });
};

const kirimUlang = (): void => {
    if (jedaAktif.value) return;

    router.post(resendUrl.value, {}, {
        preserveScroll: true,
        onSuccess: () => {
            form.reset("otp");
            form.clearErrors();
        },
    });
};
</script>

<template>
    <Head :title="judulHalaman" />

    <div class="relative flex min-h-[100dvh] w-full overflow-x-hidden bg-white lg:bg-[#EEF3FA]">
        <AuthHero />

        <div class="relative flex w-full flex-col bg-white px-6 py-10 sm:px-12 sm:py-12 lg:w-[440px] lg:shrink-0 lg:rounded-l-3xl lg:px-10 xl:w-[480px] xl:px-14">
            <div class="mx-auto my-auto w-full max-w-[22rem]">
                <LogoSimLab class="mb-6 h-auto w-[215px]" />

                <p class="mb-1 text-left text-3xl font-medium leading-snug text-[#1E314E] sm:text-4xl">{{ heading }}</p>
                <p class="mb-6 text-left text-sm leading-snug text-[#aab0ba] sm:text-base">
                    Kode 6 digit dikirim ke <span class="font-medium text-gray-600">{{ email }}</span>
                </p>

                <form class="space-y-5" @submit.prevent="submit">
                    <div>
                        <label for="otp" class="mb-1.5 block text-xs font-medium text-gray-600">Kode Verifikasi</label>
                        <input
                            id="otp"
                            v-model="form.otp"
                            type="text"
                            inputmode="numeric"
                            maxlength="6"
                            autocomplete="one-time-code"
                            autofocus
                            placeholder="000000"
                            class="block w-full rounded-md border bg-white px-4 py-3 text-center text-2xl tracking-[0.5em] text-gray-800 placeholder-gray-300 focus:outline-none"
                            :class="form.errors.otp ? 'border-red-400 focus:border-red-500' : 'border-gray-300 focus:border-[#395D93]'"
                        />
                        <InputError :message="form.errors.otp" />

                        <p
                            v-if="jedaAktif"
                            class="mt-1.5 text-xs leading-relaxed text-amber-700"
                            role="status"
                            aria-live="polite"
                        >
                            Kode baru bisa diminta dalam
                            <span class="font-semibold tabular-nums">{{ jedaTeks }}</span>.
                        </p>
                    </div>

                    <p class="text-xs text-gray-500">
                        <template v-if="kodeKedaluwarsa">Kode sudah kedaluwarsa. Silakan kirim ulang.</template>
                        <template v-else>
                            Kode berlaku <span class="font-medium tabular-nums text-gray-600">{{ berlakuTeks }}</span>.
                        </template>
                    </p>

                    <button
                        type="submit"
                        :disabled="form.processing || kodeKedaluwarsa"
                        class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#2C4768] px-5 py-3 text-lg font-medium text-white transition duration-200 hover:bg-[#16253C] disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {{ form.processing ? "Memeriksa..." : tombolVerifikasi }}
                    </button>

                    <button
                        type="button"
                        :disabled="jedaAktif"
                        class="w-full rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50"
                        @click="kirimUlang"
                    >
                        <template v-if="jedaAktif">Kirim ulang dalam {{ jedaTeks }}</template>
                        <template v-else>Kirim Ulang Kode</template>
                    </button>

                    <p class="text-center text-xs text-gray-500 sm:text-sm">
                        Salah email?
                        <Link :href="backUrl" class="font-medium text-indigo-600 hover:text-indigo-500">{{ backLabel }}</Link>
                    </p>
                </form>
            </div>

            <p class="mx-auto mt-8 w-full max-w-[22rem] text-center text-xs text-gray-400">
                © 2026 SIM Lab. All rights reserved.
            </p>
        </div>
    </div>

    <Sonner />
</template>
