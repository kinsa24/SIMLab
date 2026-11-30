<script setup lang="ts">
import { ref } from "vue";
import { FileDown, Eye, Loader2 } from "lucide-vue-next";
import PageHero from "@/Components/Hero/PageHero.vue";
import HeroButton from "@/Components/Button/HeroButton.vue";
import { tanggalSaja } from "@/utils/date";
import { getCsrfHeaders } from "@/lib/http";
import { toast } from "vue-sonner";
import type { Pengadaan } from "@/types/models";

const props = defineProps<{
    pengadaan: Pengadaan;
}>();

const isSelesai = props.pengadaan.status === "selesai";
const generating = ref(false);

function bastUrl(): string {
    return stafPath(`/admin/pengadaan/${tanggalSaja(props.pengadaan.tanggal)}/${props.pengadaan.id}/bast`);
}

function previewBast(): void {
    window.open(`${bastUrl()}/preview`, "_blank");
}

async function generateBast(): Promise<void> {
    generating.value = true;

    try {
        const response = await fetch(bastUrl(), {
            method: "POST",
            headers: {
                Accept: "application/pdf",
                ...getCsrfHeaders(),
            },
        });

        const contentType = response.headers.get("content-type") ?? "";

        if (!response.ok || !contentType.includes("application/pdf")) {
            throw new Error("BAST gagal dibuat. Silakan coba lagi.");
        }

        const blob = await response.blob();
        const url = URL.createObjectURL(blob);
        const anchor = document.createElement("a");
        anchor.href = url;
        anchor.download =
            response.headers.get("content-disposition")?.match(/filename="?([^";]+)"?/)?.[1] ?? "BAST.pdf";
        anchor.click();
        URL.revokeObjectURL(url);
    } catch (error) {
        toast.error("Error", {
            description: error instanceof Error ? error.message : "BAST gagal dibuat.",
        });
    } finally {
        generating.value = false;
    }
}
</script>

<template>
    <PageHero
        :breadcrumb="isSelesai ? 'Pengadaan › Detail' : 'Pengadaan › Edit'"
        :parent-href="stafPath('/admin/pengadaan')"
        :title="pengadaan.periode"
        title-class="text-[26px] sm:text-[28px]"
    >
        <template v-if="isSelesai" #actions>
            <!-- <HeroButton class="shrink-0" type="button" @click="previewBast">
                <Eye class="size-3.5" />
                Preview
            </HeroButton> -->

            <HeroButton class="shrink-0 disabled:opacity-60" type="button" :disabled="generating" @click="generateBast">
                <Loader2 v-if="generating" class="size-3.5 animate-spin" />
                <FileDown v-else class="size-3.5" />
                {{ generating ? "Memproses..." : "Generate" }}
            </HeroButton>
        </template>
    </PageHero>
</template>
