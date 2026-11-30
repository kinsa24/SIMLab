<script setup lang="ts">
import { Head } from "@inertiajs/vue3";

interface Surat {
    penandatangan_nama: string;
    penandatangan_jabatan: string;
    penandatangan_nip: string | null;
    penandatangan_foto: string | null;
    tanggal_terbit: string;
    perihal_lengkap: string;
    tujuan: string;
}

defineProps<{
    surat: Surat;
}>();
</script>

<template>
    <Head title="Verifikasi Surat" />

    <div class="flex min-h-screen items-center justify-center bg-gradient-to-br from-slate-900 to-slate-800 p-4">
        <div class="w-full max-w-sm">
            <div class="mb-8 text-center">
                <img src="/images/unm_emas.png" alt="UNM Emas" class="mx-auto h-20 w-20 object-contain" />
                <h1 class="mt-4 text-lg sm:text-xl font-bold text-white">VERIFIKASI DIGITAL</h1>
                <!-- <p class="text-xs sm:text-sm text-slate-400">
                    Jurusan Teknik Informatika dan Komputer
                </p> -->
                <p class="text-xs sm:text-sm text-slate-400 mt-2">Fakultas Teknik Universitas Negeri Makassar</p>
            </div>

            <div class="rounded-lg bg-white p-6 shadow-xl">
                <!-- Status Badge -->
                <div class="mb-5">
                    <span class="inline-flex items-center gap-1 rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                        <svg class="h-3 w-3" fill="currentColor" viewBox="0 0 20 20">
                            <path
                                fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                clip-rule="evenodd"
                            />
                        </svg>
                        TANDA TANGAN VALID
                    </span>
                </div>

                <!-- Penandatangan -->
                <div class="mb-5 flex items-center gap-4">
                    <div
                        class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-2xl border-2 border-blue-200 shadow-lg shadow-blue-400/40 ring-1 ring-blue-100"
                    >
                        <img
                            :src="surat.penandatangan_foto ?? '/images/profile_picture.svg'"
                            :alt="surat.penandatangan_nama"
                            class="h-full w-full scale-125 object-cover"
                        />
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase text-slate-400">
                            {{ surat.penandatangan_jabatan }}
                        </p>
                        <p class="mt-1 text-sm sm:text-base font-bold text-slate-900">
                            {{ surat.penandatangan_nama }}
                        </p>
                        <p v-if="surat.penandatangan_nip" class="text-xs sm:text-sm text-slate-500">NIP. {{ surat.penandatangan_nip }}</p>
                    </div>
                </div>

                <!-- Detail -->
                <div class="space-y-0">
                    <div class="flex items-center py-2.5 first:pt-0 last:pb-0">
                        <span class="w-20 shrink-0 pr-2 text-xs font-semibold uppercase tracking-wide text-slate-400">Tanggal</span>
                        <span class="border-l-2 border-blue-500 pl-3 font-bold text-slate-700">{{ surat.tanggal_terbit }}</span>
                    </div>
                    <div class="flex items-center py-2.5">
                        <span class="w-20 shrink-0 pr-2 text-xs font-semibold uppercase tracking-wide text-slate-400">Perihal</span>
                        <span class="border-l-2 border-blue-500 pl-3 font-bold text-slate-700">{{ surat.perihal_lengkap }}</span>
                    </div>
                    <div class="flex items-center py-2.5 last:pb-0">
                        <span class="w-20 shrink-0 pr-2 text-xs font-semibold uppercase tracking-wide text-slate-400">Tujuan</span>
                        <span class="border-l-2 border-blue-500 pl-3 font-bold text-slate-700">{{ surat.tujuan }}</span>
                    </div>
                </div>
            </div>

            <p class="mt-6 text-center text-xs text-slate-500">
                &copy; {{ new Date().getFullYear() }} SIM Lab - Sistem Informasi Manajemen Laboratorium
            </p>
        </div>
    </div>
</template>
