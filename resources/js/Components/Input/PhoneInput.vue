<script setup lang="ts">
import { computed } from "vue";
import { formatNoHp, normalisasiNoHp, ekstrakDigit, isInternasional, MAX_DIGIT_HP } from "@/utils/phone";

const digits = defineModel<string>({ default: "" });

const tampilan = computed(() => formatNoHp(digits.value));

function onInput(e: Event) {
    const ev = e as InputEvent;
    const el = e.target as HTMLInputElement;

    const pos = el.selectionStart ?? el.value.length;
    let digitKiri = ekstrakDigit(el.value.slice(0, pos)).length;
    const dikonversi = isInternasional(ekstrakDigit(el.value));
    let next = normalisasiNoHp(el.value);

    // 62 di awal: jumlah digit berubah drastis, kursor dipindah ke akhir
    if (dikonversi) digitKiri = next.length;

    // Backspace/Delete yang hanya mengenai "-": hapus digit di sebelahnya
    if (!dikonversi && ev.inputType?.startsWith("delete") && next.length === digits.value.length) {
        const idx = ev.inputType === "deleteContentForward" ? digitKiri : digitKiri - 1;
        if (idx >= 0 && idx < next.length) {
            next = next.slice(0, idx) + next.slice(idx + 1);
            digitKiri = idx;
        }
    }

    digits.value = next;
    el.value = formatNoHp(next);

    // kembalikan kursor di antara digit yang sama
    let hitung = 0;
    let posBaru = 0;
    while (posBaru < el.value.length && hitung < digitKiri) {
        if (/\d/.test(el.value[posBaru])) hitung++;
        posBaru++;
    }
    el.setSelectionRange(posBaru, posBaru);
}
</script>

<template>
    <input
        type="text"
        inputmode="numeric"
        autocomplete="tel"
        :maxlength="MAX_DIGIT_HP + 9"
        :value="tampilan"
        @input="onInput"
    />
</template>
