<script setup lang="ts">
import ItemCard from "@/Components/Card/ItemCard.vue";
import WhatsappIcon from "@/Components/Icons/WhatsappIcon.vue";

defineProps<{
    kontakAdmin: { nomor: string; href: string } | null;
}>();
</script>

<template>
    <!-- Pita kontak full-bleed; hanya tampil bila nomor admin sudah diatur. -->
    <section
        v-if="kontakAdmin"
        class="-mx-4 md:-mx-6 -mb-4 md:-mb-6 mt-16 border-t border-[#D3E1F5] bg-[#E8F0FB] px-6 py-16 text-center dark:border-[#1E314E] dark:bg-[#16233A]"
    >
        <h2 class="text-2xl font-semibold text-slate-900 dark:text-white sm:text-3xl">Masih Punya Pertanyaan?</h2>
        <p class="mt-3 text-sm text-slate-500 dark:text-slate-400">Silahkan hubungi admin laboratorium. Hubungi lewat nomor berikut.</p>

        <div class="mt-8 flex justify-center">
            <ItemCard
                as="a"
                :href="kontakAdmin.href"
                target="_blank"
                rel="noopener noreferrer"
                padding="px-8 py-6"
                theme="slate"
                class="inline-flex min-w-[12rem] flex-col items-center gap-1 hover:shadow-md"
            >
                <span class="mb-2 flex h-11 w-11 items-center justify-center rounded-full bg-emerald-50 dark:bg-emerald-950/40">
                    <WhatsappIcon class="h-6 w-6" />
                </span>
                <span class="font-semibold text-slate-900 dark:text-white">
                    {{ kontakAdmin.nomor }}
                </span>
                <span class="text-xs text-slate-500 dark:text-slate-400">
                    Admin Laboratorium
                </span>
            </ItemCard>
        </div>
    </section>
</template>
