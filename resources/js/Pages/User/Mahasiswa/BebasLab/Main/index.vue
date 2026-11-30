<script setup lang="ts">
import { toRef } from "vue";
import { Head } from "@inertiajs/vue3";
import type { UserProfil, SuratBebasLab, PinjamanBelumKembali } from "@/types/models";
import UserLayout from "@/Layouts/UserLayouts/index.vue";
import StatusIdle from "./StatusIdle.vue";
import StatusChecking from "./StatusChecking.vue";
import StatusClean from "./StatusClean.vue";
import StatusNotEligible from "./StatusNotEligible.vue";
import StatusDone from "./StatusDone.vue";
import RiwayatSurat from "./RiwayatSurat.vue";
import { useBebasLab } from "../composables/useBebasLab";

const props = defineProps<{
    user: UserProfil;
    surat: SuratBebasLab | null;
    pinjamanList: PinjamanBelumKembali[];
}>();

const { state, hasSurat, jumlahBelumKembali, checkStatus, cancel, generateSurat, unduhUlang } = useBebasLab(
    toRef(props, "surat"),
    toRef(props, "pinjamanList"),
);

function onGenerate(payload: { alamat: string; no_hp: string }) {
    generateSurat(payload);
}
</script>

<template>
    <UserLayout>
        <Head title="Bebas Lab" />

        <div class="flex justify-center">
            <div class="w-full max-w-md space-y-6">
                <!-- Label atas -->
                <p class="text-center text-xs sm:text-sm font-medium text-slate-400">Bebas laboratorium</p>

                <!-- STATE: Idle -->
                <template v-if="state === 'idle'">
                    <StatusIdle @check="checkStatus" />
                </template>

                <!-- STATE: Checking -->
                <template v-else-if="state === 'checking'">
                    <StatusChecking @cancel="cancel" />
                </template>

                <!-- STATE: Clean -->
                <template v-else-if="state === 'clean'">
                    <StatusClean @generate="onGenerate" />
                </template>

                <!-- STATE: Not eligible -->
                <template v-else-if="state === 'not_eligible'">
                    <StatusNotEligible :jumlah-belum-kembali="jumlahBelumKembali" @recheck="checkStatus" />
                </template>

                <!-- STATE: Done -->
                <template v-else-if="state === 'done'">
                    <StatusDone />
                </template>

                <!-- Riwayat Surat -->
                <RiwayatSurat v-if="hasSurat && surat" :surat="surat" @buka="unduhUlang" />
            </div>
        </div>
    </UserLayout>
</template>
