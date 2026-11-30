<script setup lang="ts">
import { Inbox } from "lucide-vue-next";
import RequestStatusBadge from "@/Components/Badge/RequestStatusBadge.vue";
import { formatTanggal } from "@/utils/date";
import type { RequestBarang } from "@/types/models";

defineProps<{
    requests: RequestBarang[];
}>();
</script>

<template>
    <section class="min-w-0 overflow-hidden rounded-xl border border-border bg-card">
        <div class="flex items-center gap-2.5 border-b border-border px-4 py-3.5 sm:px-5">
            <Inbox class="size-4 text-muted-foreground" aria-hidden="true" />
            <h2 class="text-sm font-semibold text-foreground">Riwayat usulan saya</h2>
        </div>

        <!-- Empty state -->
        <div v-if="!requests.length" class="flex flex-col items-center gap-1.5 px-5 py-10 text-center">
            <Inbox class="h-8 w-8 text-muted-foreground" aria-hidden="true" />
            <p class="text-sm font-medium text-foreground">Belum ada usulan</p>
            <p class="text-xs text-muted-foreground">
                Barang yang kamu usulkan akan muncul di sini. Mulai dari form di atas.
            </p>
        </div>

        <!-- Daftar usulan -->
        <div v-else class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-border text-[13px] font-semibold text-foreground">
                        <th class="px-4 py-3 sm:px-5">Barang</th>
                        <th class="w-24 px-4 py-3 text-right sm:px-5">Jumlah</th>
                        <th class="w-32 px-4 py-3 sm:px-5">Status</th>
                        <th class="px-4 py-3 sm:px-5">Catatan admin</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-border text-muted-foreground">
                    <tr v-for="item in requests" :key="item.id" class="align-top">
                        <td class="px-4 py-3 sm:px-5">
                            <span class="block font-medium text-foreground">{{ item.nama_barang }}</span>
                            <span class="mt-0.5 block text-[11px] text-muted-foreground">
                                Diajukan {{ formatTanggal(item.created_at) }}
                            </span>
                        </td>

                        <td class="px-4 py-3 text-right tabular-nums sm:px-5">{{ item.jumlah }}</td>

                        <td class="px-4 py-3 sm:px-5">
                            <RequestStatusBadge :status="item.status" dot />
                        </td>

                        <td class="px-4 py-3 sm:px-5">{{ item.catatan_admin || "-" }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>
