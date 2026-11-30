<script setup lang="ts">
import { ref } from "vue";
import {
    AlertDialog,
    AlertDialogTrigger,
    AlertDialogContent,
    AlertDialogHeader,
    AlertDialogTitle,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogCancel,
} from "@/Components/ui/alert-dialog";
import { ShieldCheck, TriangleAlert, FileBadge } from "lucide-vue-next";
import { Button } from "@/Components/ui/button";
import PhoneInput from "@/Components/Input/PhoneInput.vue";

const emit = defineEmits<{
    (e: "generate", payload: { alamat: string; no_hp: string }): void;
}>();

const dialogOpen = ref(false);

// Selalu mulai kosong setiap modal dibuka (tanpa prefill dari DB).
const alamat = ref("");
const noHp = ref("");

const submitted = ref(false);

const alamatError = ref("");
const noHpError = ref("");

function validasi(): boolean {
    alamatError.value = "";
    noHpError.value = "";

    if (alamat.value.trim() === "") {
        alamatError.value = "Alamat wajib diisi.";
    } else if (alamat.value.trim().length > 100) {
        alamatError.value = "Alamat maksimal 100 karakter.";
    }

    const digits = noHp.value.replace(/\D/g, "");
    if (digits === "") {
        noHpError.value = "Kontak wajib diisi.";
    } else if (digits.length < 9 || digits.length > 15) {
        noHpError.value = "Kontak harus 9-15 digit.";
    }

    return alamatError.value === "" && noHpError.value === "";
}

function handleGenerate() {
    submitted.value = true;
    if (!validasi()) return;

    dialogOpen.value = false;
    emit("generate", { alamat: alamat.value.trim(), no_hp: noHp.value.replace(/\D/g, "") });
}
</script>

<template>
    <div class="flex flex-col items-center text-center">
        <div class="flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 dark:bg-emerald-900/30">
            <ShieldCheck class="h-7 w-7 text-emerald-600 dark:text-emerald-400" />
        </div>
        <h2 class="mt-4 text-xl sm:text-2xl font-medium text-slate-900 dark:text-white">Peminjaman anda bersih</h2>
        <p class="mt-2 max-w-[340px] text-xs sm:text-sm text-slate-500">Kamu bisa lanjut membuat dokumen bebas lab.</p>
    </div>

    <AlertDialog v-model:open="dialogOpen">
        <AlertDialogTrigger as-child>
            <Button variant="dark" type="button" class="h-11 w-full rounded-xl px-6 transition">
                Generate
            </Button>
        </AlertDialogTrigger>

        <AlertDialogContent class="max-w-md rounded-[2rem] [-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
            <AlertDialogHeader>
                <AlertDialogTitle>Lengkapi Data Kamu</AlertDialogTitle>
                <AlertDialogDescription>
                    Isi alamat dan kontak, lalu klik Finalisasi untuk mencetak surat bebas lab.
                </AlertDialogDescription>
            </AlertDialogHeader>

            <!-- Input alamat & kontak -->
            <div class="space-y-3 rounded-xl border border-slate-100 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-800/50">
                <!-- Alamat (input) -->
                <div class="flex items-start gap-3">
                    <div class="min-w-0 flex-1">
                        <label for="bebas-lab-alamat" class="text-xs text-black dark:text-gray-300">
                            Alamat <span class="text-red-500" aria-hidden="true">*</span>
                        </label>
                        <textarea
                            id="bebas-lab-alamat"
                            v-model="alamat"
                            rows="1"
                            maxlength="100"
                            placeholder="Jl. Sultan Alauddin"
                            class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:border-slate-400 focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                            @blur="submitted && validasi()"
                        ></textarea>
                        <p v-if="alamatError" class="mt-1 text-xs text-red-500">{{ alamatError }}</p>
                    </div>
                </div>

                <!-- Kontak (input) -->
                <div class="flex items-start gap-3">
                    <div class="min-w-0 flex-1">
                        <label for="bebas-lab-kontak" class="text-xs text-black dark:text-gray-300">
                            Kontak <span class="text-red-500" aria-hidden="true">*</span>
                        </label>
                        <PhoneInput
                            id="bebas-lab-kontak"
                            v-model="noHp"
                            placeholder="08xx-xxxx-xxxx"
                            class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:border-slate-400 focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                            @blur="submitted && validasi()"
                        />
                        <p v-if="noHpError" class="mt-1 text-xs text-red-500">{{ noHpError }}</p>
                    </div>
                </div>
            </div>

            <!-- Warning -->
            <div
                class="flex items-start gap-3 rounded-xl border border-amber-100 bg-amber-50 p-3.5 dark:border-amber-900/40 dark:bg-amber-950/30"
            >
                <TriangleAlert class="mt-0.5 h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" />
                <p class="text-xs leading-relaxed text-amber-700 dark:text-amber-300">
                    Perlu diperhatikan: setelah menekan Finalisasi, kamu tidak bisa meminjam Alat/Bahan Laboratorium lagi.
                </p>
            </div>

            <AlertDialogFooter class="flex-col gap-2 sm:flex-col">
                <Button variant="dark" type="button" class="h-11 w-full rounded-xl px-6 transition" @click="handleGenerate">
                    <FileBadge class="h-4 w-4" />
                    Finalisasi
                </Button>
                <AlertDialogCancel
                    class="h-10 w-full rounded-xl border-0 text-sm font-medium text-slate-500 hover:bg-slate-50 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-300"
                >
                    Batal
                </AlertDialogCancel>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
