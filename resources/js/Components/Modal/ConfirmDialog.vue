<script setup lang="ts">
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from "@/Components/ui/alert-dialog";
import { Save } from "lucide-vue-next";

withDefaults(
    defineProps<{
        open: boolean;
        title: string;
        description?: string;
        confirmLabel?: string;
        cancelLabel?: string;
        danger?: boolean;
        loading?: boolean;
        loadingLabel?: string;
        showSaveIcon?: boolean;
    }>(),
    {
        description: undefined,
        confirmLabel: undefined,
        cancelLabel: "Batal",
        danger: false,
        loading: false,
        loadingLabel: undefined,
        showSaveIcon: false,
    },
);

const emit = defineEmits<{
    (e: "update:open", value: boolean): void;
    (e: "confirm"): void;
    (e: "cancel"): void;
}>();

const confirmText = (label?: string) => {
    if (label) return label;
    return "Ya, Lanjutkan";
};
</script>

<template>
    <AlertDialog :open="open" @update:open="emit('update:open', $event)">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>{{ title }}</AlertDialogTitle>

                <AlertDialogDescription v-if="description">
                    {{ description }}
                </AlertDialogDescription>
            </AlertDialogHeader>

            <!-- Slot konten ekstra (form/textarea/pesan) -->
            <slot />

            <AlertDialogFooter>
                <AlertDialogCancel :disabled="loading" @click="emit('cancel')">
                    {{ cancelLabel }}
                </AlertDialogCancel>

                <AlertDialogAction
                    :disabled="loading"
                    :class="
                        danger
                            ? 'bg-red-600 text-white hover:bg-red-700'
                            : 'bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] text-white transition hover:brightness-110'
                    "
                    @click="emit('confirm')"
                >
                    <span
                        v-if="showSaveIcon"
                        class="mr-2 inline-flex items-center justify-center"
                    >
                        <Save class="h-3 w-3" aria-hidden="true" />
                    </span>
                    {{
                        loading
                            ? (loadingLabel ?? "Memproses...")
                            : confirmText(confirmLabel)
                    }}
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
