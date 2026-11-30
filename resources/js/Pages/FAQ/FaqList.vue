<script setup lang="ts">
import { computed, ref } from "vue";
import { ChevronDown } from "lucide-vue-next";
import type { FaqPublicKategori } from "@/types/models";

const props = defineProps<{
    kategori: FaqPublicKategori[];
}>();

const openKeys = ref<string[]>([]);

const isOpen = (key: string) => openKeys.value.includes(key);

const toggle = (key: string) => {
    openKeys.value = isOpen(key) ? openKeys.value.filter((k) => k !== key) : [...openKeys.value, key];
};

const totalFaq = computed(() => props.kategori.reduce((sum, item) => sum + item.faqs.length, 0));
</script>

<template>
    <div class="mx-auto max-w-3xl">
        <!-- Empty -->
        <p v-if="totalFaq === 0" class="text-center text-sm text-slate-500 dark:text-slate-400">Belum ada FAQ yang tersedia.</p>

        <!-- Per kategori -->
        <template v-else>
            <section v-for="item in kategori" :key="item.id" class="mb-6 last:mb-0">
                <div class="mb-1 flex items-baseline justify-between gap-3">
                    <h2 class="text-[15px] font-semibold text-slate-900 sm:text-base dark:text-white">
                        {{ item.nama }}
                    </h2>
                </div>
                <div class="mb-4 h-px w-full bg-slate-200 dark:bg-slate-800" />

                <div class="space-y-1.5">
                    <div
                        v-for="faq in item.faqs"
                        :key="faq.id"
                        class="rounded-lg border bg-white transition-all duration-300 dark:bg-slate-800"
                        :class="
                            isOpen(`${item.id}-${faq.id}`)
                                ? 'border-[#1E314E]/30 shadow-lg shadow-[#1E314E]/25 dark:border-blue-500/40'
                                : 'border-slate-200 shadow-sm hover:shadow-md dark:border-slate-700'
                        "
                    >
                        <button
                            type="button"
                            @click="toggle(`${item.id}-${faq.id}`)"
                            :aria-expanded="isOpen(`${item.id}-${faq.id}`)"
                            class="group flex w-full items-start justify-between gap-4 px-5 py-4 text-left"
                        >
                            <span
                                class="text-[13px] font-semibold text-slate-800 transition-colors duration-200 group-hover:text-blue-600 sm:text-sm dark:text-slate-100 dark:group-hover:text-blue-400"
                            >
                                {{ faq.pertanyaan }}
                            </span>
                            <ChevronDown
                                class="mt-0.5 h-4 w-4 shrink-0 text-slate-400 transition duration-300 group-hover:text-[#1E314E] dark:group-hover:text-blue-400"
                                :class="{
                                    'rotate-180': isOpen(`${item.id}-${faq.id}`),
                                }"
                            />
                        </button>

                        <div
                            class="grid transition-[grid-template-rows] duration-300 ease-in-out"
                            :class="isOpen(`${item.id}-${faq.id}`) ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'"
                        >
                            <div class="overflow-hidden">
                                <div
                                    class="whitespace-pre-line px-5 pb-4 pr-10 text-[13px] leading-[1.7] text-[#5B677B] sm:text-[13.5px] dark:text-slate-400"
                                >
                                    {{ faq.jawaban }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </template>
    </div>
</template>
