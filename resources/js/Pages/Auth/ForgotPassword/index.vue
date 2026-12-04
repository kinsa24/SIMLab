<script setup lang="ts">
import { watch } from "vue";
import { Head, Link, useForm, usePage } from "@inertiajs/vue3";
import LogoSimLab from "@/Components/Icons/LogoSimLab.vue";
import Sonner from "@/Components/ui/sonner/Sonner.vue";
import { useFlashToasts } from "@/composables/useFlashToasts";
import { useHitungMundur } from "@/composables/useHitungMundur";
import InputError from "@/Components/Input/InputError.vue";
import AuthHero from "@/Components/Hero/AuthHero.vue";

const props = defineProps<{
    serverNow: string;
}>();

useFlashToasts();

const page = usePage();
const form = useForm({ email: "" });

const { aktif: jedaAktif, teks: jedaTeks, mulai: mulaiJeda } = useHitungMundur();

// Setelah permintaan ditolak, backend mengirim sisa detik lewat flash.
watch(
    () => page.props.flash?.otp_retry_after,
    (detik) => {
        if (typeof detik === "number" && detik > 0) {
            mulaiJeda(detik, props.serverNow);
        }
    },
    { immediate: true },
);

const submit = (): void => {
    form.post("/lupa-password", { preserveScroll: true });
};
</script>

<template>
    <Head title="Lupa Password" />

    <div class="relative flex min-h-[100dvh] w-full overflow-x-hidden bg-white lg:bg-[#EEF3FA]">
        <AuthHero />

        <div class="relative flex w-full flex-col bg-white px-6 py-10 sm:px-12 sm:py-12 lg:w-[440px] lg:shrink-0 lg:rounded-l-3xl lg:px-10 xl:w-[480px] xl:px-14">
            <div class="mx-auto my-auto w-full max-w-[22rem]">
                <LogoSimLab class="mb-6 h-auto w-[215px]" />

                <p class="mb-1 text-left text-3xl font-medium leading-snug text-[#1E314E] sm:text-4xl">Lupa Password.</p>
                <p class="mb-8 text-left text-sm leading-snug text-[#aab0ba] sm:text-base">
                    Masukkan email akun Anda. Kami akan mengirim kode verifikasi.
                </p>

                <form class="space-y-5" @submit.prevent="submit">
                    <div>
                        <label for="email" class="mb-1.5 block text-xs font-medium text-gray-600">Email</label>
                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            autocomplete="email"
                            autofocus
                            placeholder="nama@email.com"
                            class="block w-full rounded-md border bg-white px-4 py-3 text-[13px] text-gray-800 placeholder-gray-400 focus:outline-none"
                            :class="form.errors.email ? 'border-red-400 focus:border-red-500' : 'border-gray-300 focus:border-[#395D93]'"
                        />
                        <InputError :message="form.errors.email" />

                        <p
                            v-if="jedaAktif"
                            class="mt-1.5 text-xs leading-relaxed text-amber-700"
                            role="status"
                            aria-live="polite"
                        >
                            Tunggu
                            <span class="font-semibold tabular-nums">{{ jedaTeks }}</span>
                            lagi sebelum meminta kode baru.
                        </p>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing || jedaAktif"
                        class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#2C4768] px-5 py-3 text-lg font-medium text-white transition duration-200 hover:bg-[#16253C] disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <template v-if="form.processing">Mengirim...</template>
                        <template v-else-if="jedaAktif">Tunggu {{ jedaTeks }}</template>
                        <template v-else>Kirim Kode</template>
                    </button>

                    <p class="text-center text-xs text-gray-500 sm:text-sm">
                        Ingat password?
                        <Link href="/login" class="font-medium text-indigo-600 hover:text-indigo-500">Log in</Link>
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
