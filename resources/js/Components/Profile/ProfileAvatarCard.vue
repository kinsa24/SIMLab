<script setup lang="ts">
import { ref } from "vue";
import Dropdown from "@/Components/Dropdown/Dropdown.vue";
import ActionDropdownItem from "@/Components/Dropdown/ActionDropdownItem.vue";
import InputError from "@/Components/Input/InputError.vue";
import { Pencil, Trash2, Upload, User } from "lucide-vue-next";

const props = withDefaults(
    defineProps<{
        photoUrl?: string;
        name: string;
        sub?: string;
        prodi?: string;
        error?: string;
    }>(),
    {
        photoUrl: undefined,
        sub: undefined,
        prodi: undefined,
        error: undefined,
    },
);

const emit = defineEmits<{
    (e: "change", event: Event): void;
    (e: "remove"): void;
}>();

const fileInput = ref<HTMLInputElement | null>(null);

function pickFile() {
    fileInput.value?.click();
}

function onAvatarClick(e: MouseEvent) {
    if (!props.photoUrl) {
        e.stopPropagation();
        pickFile();
    }
}
</script>

<template>
    <div class="flex flex-col items-center text-center">
        <Dropdown align="right" width="48" close-on-click fixed>
            <template #trigger>
                <div class="relative" @click="onAvatarClick">
                    <div
                        class="flex h-32 w-32 items-center justify-center overflow-hidden rounded-full border-4 border-gray-100 bg-gray-100 dark:border-gray-700 dark:bg-gray-800"
                    >
                        <img v-if="photoUrl" :src="photoUrl" alt="Foto Profil" class="h-full w-full object-cover" />
                        <User v-else class="h-14 w-14 text-gray-400 dark:text-gray-500" />
                    </div>

                    <button
                        type="button"
                        title="Edit Foto"
                        class="absolute bottom-1 right-1 flex h-9 w-9 items-center justify-center rounded-full bg-secondary text-secondary-foreground shadow-md ring-2 ring-white transition hover:bg-secondary/80 dark:ring-gray-900"
                    >
                        <Pencil class="h-4 w-4" />
                    </button>
                </div>
            </template>

            <template #content>
                <ActionDropdownItem :icon="Upload" label="Ganti Profil" @click="pickFile" />
                <ActionDropdownItem :icon="Trash2" label="Hapus Profil" variant="danger" @click="emit('remove')" />
            </template>
        </Dropdown>

        <input ref="fileInput" type="file" accept="image/*" class="hidden" @change="emit('change', $event)" />

        <InputError class="mt-2 w-full" :message="error" />

        <h2 class="mt-5 text-base sm:text-lg font-semibold text-gray-800 dark:text-white/90">
            {{ name }}
        </h2>
        <p v-if="sub" class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">{{ sub }}</p>
        <p v-if="prodi" class="mt-2 text-base sm:text-lg font-medium text-gray-600 dark:text-gray-300">
            {{ prodi }}
        </p>
    </div>
</template>
