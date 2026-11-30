<script setup lang="ts">
import { computed, ref } from "vue";
import InputLabel from "@/Components/Select/InputLabel.vue";
import InputError from "@/Components/Input/InputError.vue";
import { ImagePlus, X } from "lucide-vue-next";
import { MAX_FOTO_MB } from "@/composables/useRequestBarangMeta";

const props = defineProps<{
    file: File | null;
    preview: string | null;
    error: string | null;
}>();

const emit = defineEmits<{
    (e: "change", event: Event): void;
    (e: "remove"): void;
}>();

const input = ref<HTMLInputElement | null>(null);

const ukuran = computed(() => {
    if (!props.file) return "";

    const kb = props.file.size / 1024;
    return kb >= 1024 ? `${(kb / 1024).toFixed(1)} MB` : `${Math.max(1, Math.round(kb))} KB`;
});

function bukaPemilih() {
    input.value?.click();
}

function onRemove() {
    if (input.value) input.value.value = "";
    emit("remove");
}
</script>

<template>
    <div>
        <InputLabel for="foto-barang" required>
            Gambar Barang
        </InputLabel>

        <input
            id="foto-barang"
            ref="input"
            type="file"
            accept="image/jpeg,image/png"
            class="hidden"
            @change="emit('change', $event)"
        />

        <!-- Belum ada foto: area unggah -->
        <button
            v-if="!file"
            type="button"
            class="mt-1.5 flex w-full flex-col items-center gap-1.5 rounded-lg border border-dashed border-input bg-muted px-4 py-5 text-center transition-colors hover:border-primary hover:bg-card"
            @click="bukaPemilih"
        >
            <ImagePlus class="h-5 w-5 text-muted-foreground" aria-hidden="true" />
            <span class="text-xs font-medium text-foreground">Upload Gambar</span>
            <span class="text-[11px] text-muted-foreground">JPG atau PNG, maksimal {{ MAX_FOTO_MB }} MB</span>
        </button>

        <!-- Sudah ada foto: pratinjau + hapus -->
        <div v-else class="mt-1.5 flex items-center gap-3 rounded-lg border border-border bg-muted px-3 py-2.5">
            <img
                v-if="preview"
                :src="preview"
                alt="Pratinjau foto barang"
                class="h-12 w-12 shrink-0 rounded-md border border-border object-cover"
            />

            <div class="min-w-0 flex-1">
                <p class="truncate text-xs font-medium text-foreground">{{ file.name }}</p>
                <p class="text-[11px] tabular-nums text-muted-foreground">{{ ukuran }}</p>
            </div>

            <button
                type="button"
                aria-label="Hapus foto barang"
                title="Hapus"
                class="shrink-0 rounded-md p-1.5 text-muted-foreground transition-colors hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/10 dark:hover:text-red-400"
                @click="onRemove"
            >
                <X class="h-4 w-4" aria-hidden="true" />
            </button>
        </div>

        <InputError :message="error ?? undefined" />
    </div>
</template>
