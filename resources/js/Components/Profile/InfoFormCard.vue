<script setup lang="ts">
import { computed } from "vue";
import SurfaceCard from "@/Components/Card/SurfaceCard.vue";
import InputLabel from "@/Components/Select/InputLabel.vue";
import type { ProfilUser } from "@/composables/useProfil";

const props = defineProps<{
    user: ProfilUser;
}>();

// Label identitas mengikuti peran akun.
const labelIdentifier = computed(() => {
    if (props.user.role === "admin" || props.user.role === "dosen") return "NIP";
    if (props.user.role === "laboran") return "Username";

    return "NIM";
});

const disabledInput =
    "block w-full cursor-not-allowed rounded-lg border border-gray-300 bg-gray-100 px-3 py-2 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white/90";
</script>

<template>
    <SurfaceCard rounded="lg">
        <h3 class="text-xs sm:text-sm font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Info Pengguna</h3>

        <div class="mt-4 space-y-4">
            <div class="grid gap-1 sm:grid-cols-[160px_minmax(0,1fr)] sm:items-center sm:gap-4">
                <InputLabel for="nama" value="Nama" required />
                <input id="nama" name="nama" type="text" autocomplete="name" :value="user.nama_lengkap" disabled :class="disabledInput" />
            </div>

            <div class="grid gap-1 sm:grid-cols-[160px_minmax(0,1fr)] sm:items-center sm:gap-4">
                <InputLabel for="identifier" :value="labelIdentifier" required />
                <input
                    id="identifier"
                    name="identifier"
                    type="text"
                    autocomplete="off"
                    :value="user.identifier"
                    disabled
                    :class="disabledInput"
                />
            </div>

            <div class="grid gap-1 sm:grid-cols-[160px_minmax(0,1fr)] sm:items-center sm:gap-4">
                <InputLabel for="email" value="Email" required />
                <input id="email" name="email" type="email" autocomplete="email" :value="user.email" disabled :class="disabledInput" />
            </div>
        </div>
    </SurfaceCard>
</template>