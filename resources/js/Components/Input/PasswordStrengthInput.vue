<script setup lang="ts">
import { computed, ref } from "vue";
import { Check, Eye, EyeOff, X } from "lucide-vue-next";
import InputLabel from "@/Components/Select/InputLabel.vue";
import InputError from "@/Components/Input/InputError.vue";

const props = withDefaults(
    defineProps<{
        modelValue: string;
        id: string;
        label: string;
        placeholder?: string;
        autocomplete?: string;
        error?: string;
        inputClass?: string;
        floatingLabel?: boolean;
        showStrength?: boolean;
        hint?: string;
        hintClass?: string;
        autofocus?: boolean;
    }>(),
    {
        placeholder: "Password",
        autocomplete: "new-password",
        error: undefined,
        inputClass: undefined,
        floatingLabel: false,
        showStrength: true,
        hint: undefined,
        hintClass: "mt-1 text-xs text-[#1E314E] dark:text-[#8CA8CC]",
        autofocus: false,
    },
);

const emit = defineEmits<{
    (e: "update:modelValue", value: string): void;
}>();

const defaultInputClass =
    "block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90";

const visible = ref(false);

const requirements = [
    { regex: /.{8,}/, text: "Minimal 8 karakter" },
    { regex: /[0-9]/, text: "Minimal 1 angka" },
    { regex: /[a-z]/, text: "Minimal 1 huruf kecil" },
    { regex: /[A-Z]/, text: "Minimal 1 huruf besar" },
];

const strength = computed(() =>
    requirements.map((req) => ({
        met: req.regex.test(props.modelValue),
        text: req.text,
    })),
);

const strengthScore = computed(() => strength.value.filter((req) => req.met).length);

const strengthColor = computed(() => {
    const score = strengthScore.value;
    if (score === 0) return "bg-gray-300 dark:bg-gray-600";
    if (score <= 1) return "bg-red-500";
    if (score <= 2) return "bg-orange-500";
    if (score === 3) return "bg-amber-500";
    return "bg-emerald-500";
});

const strengthText = computed(() => {
    const score = strengthScore.value;
    if (score === 0) return "Masukkan password";
    if (score <= 2) return "Password lemah";
    if (score === 3) return "Password sedang";
    return "Password kuat";
});
</script>

<template>
    <div :class="floatingLabel ? 'relative' : ''">
        <p v-if="floatingLabel" class="absolute -mt-3 ml-2 z-10 bg-white px-2 font-medium text-gray-600">
            {{ label }}
        </p>
        <InputLabel v-else :for="id" :value="label" />

        <div class="relative" :class="floatingLabel ? '' : 'mt-1.5'">
            <slot name="icon" />

            <input
                :id="id"
                :value="modelValue"
                :type="visible ? 'text' : 'password'"
                :placeholder="placeholder"
                :autocomplete="autocomplete"
                :autofocus="autofocus"
                :aria-invalid="showStrength ? strengthScore < 4 : undefined"
                :aria-describedby="showStrength ? `${id}-strength` : undefined"
                :class="[inputClass ?? defaultInputClass, '!pr-10']"
                @input="emit('update:modelValue', ($event.target as HTMLInputElement).value)"
            />

            <button
                type="button"
                class="absolute inset-y-0 right-0 flex h-full w-9 items-center justify-center text-gray-400 transition-colors hover:text-gray-700 focus:z-10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#395D93] dark:hover:text-gray-200"
                :aria-label="visible ? 'Sembunyikan password' : 'Tampilkan password'"
                :aria-pressed="visible"
                @click="visible = !visible"
            >
                <EyeOff v-if="visible" :size="16" :stroke-width="2" aria-hidden="true" />
                <Eye v-else :size="16" :stroke-width="2" aria-hidden="true" />
            </button>
        </div>

        <InputError :message="error" />

        <p v-if="hint" :class="hintClass">{{ hint }}</p>

        <div v-if="showStrength" :id="`${id}-strength`" class="mt-3">
            <div
                class="h-1 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700"
                role="progressbar"
                :aria-valuenow="strengthScore"
                aria-valuemin="0"
                aria-valuemax="4"
                aria-label="Kekuatan password"
            >
                <div
                    :class="[strengthColor, 'h-full transition-all duration-500 ease-out']"
                    :style="{ width: `${(strengthScore / 4) * 100}%` }"
                />
            </div>

            <p class="mb-2 mt-3 text-sm font-medium text-gray-700 dark:text-gray-300">{{ strengthText }}. Wajib mengandung:</p>

            <ul class="space-y-1.5" aria-label="Syarat password">
                <li v-for="req in strength" :key="req.text" class="flex items-center gap-2">
                    <Check v-if="req.met" :size="16" class="shrink-0 text-emerald-500" aria-hidden="true" />
                    <X v-else :size="16" class="shrink-0 text-gray-400 dark:text-gray-500" aria-hidden="true" />
                    <span :class="['text-xs', req.met ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-500 dark:text-gray-400']">
                        {{ req.text }}
                        <span class="sr-only">
                            {{ req.met ? " - Syarat terpenuhi" : " - Syarat belum terpenuhi" }}
                        </span>
                    </span>
                </li>
            </ul>
        </div>
    </div>
</template>
