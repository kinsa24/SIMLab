<script setup lang="ts">
import { CheckCircle2, AlertTriangle, TrendingUp, Package } from "lucide-vue-next";
import PageHero from "@/Components/Hero/PageHero.vue";
import { formatTanggal } from "@/utils/date";
import type { Ringkasan } from "../composables/useStokOpnameDetail";
import type { StokOpname } from "@/types/models";

const props = defineProps<{
    opname: StokOpname;
    ringkasan: Ringkasan;
}>();

// Breadcrumb mengikuti identitas kegiatan bila opname punya induk.
const breadcrumb = props.opname.kegiatan
    ? `Stok Opname › ${props.opname.kegiatan.nama} › Detail`
    : "Stok Opname › Detail";

const parentHref = props.opname.kegiatan
    ? stafPath(`/admin/stok-opname/kegiatan/${props.opname.kegiatan.id}`)
    : stafPath("/admin/stok-opname");
</script>

<template>
    <PageHero
        :breadcrumb="breadcrumb"
        :parent-href="parentHref"
        :title="`Stok Opname ${formatTanggal(props.opname.tanggal_opname)}`"
        title-class="text-[26px] sm:text-[28px]"
    >
        <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-2">
            <p class="flex items-center gap-1.5 text-xs text-slate-300">
                <Package class="size-3.5 shrink-0" aria-hidden="true" />
                {{ props.ringkasan.total }} item
            </p>

            <div class="flex flex-wrap items-center gap-1.5">
                <span
                    class="inline-flex items-center gap-1.5 rounded-lg border border-white/15 bg-white/10 px-2.5 py-1 text-xs font-medium text-white"
                >
                    <CheckCircle2 class="size-3.5 shrink-0" aria-hidden="true" />
                    {{ props.ringkasan.sesuai }} sesuai
                </span>

                <span
                    class="inline-flex items-center gap-1.5 rounded-lg border border-white/15 bg-white/10 px-2.5 py-1 text-xs font-medium text-white"
                >
                    <AlertTriangle class="size-3.5 shrink-0" aria-hidden="true" />
                    {{ props.ringkasan.kurang }} tidak sesuai
                </span>

                <span
                    class="inline-flex items-center gap-1.5 rounded-lg border border-white/15 bg-white/10 px-2.5 py-1 text-xs font-medium text-white"
                >
                    <TrendingUp class="size-3.5 shrink-0" aria-hidden="true" />
                    {{ props.ringkasan.lebih }} lebih
                </span>
            </div>
        </div>
    </PageHero>
</template>
