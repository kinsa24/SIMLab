<script setup lang="ts">
import { computed, ref } from "vue";
import AdminLayout from "@/Layouts/AdminLayouts/index.vue";
import { Head } from "@inertiajs/vue3";
import { Eye } from "lucide-vue-next";
import PageHero from "@/Components/Hero/PageHero.vue";
import FilterDropdown from "@/Components/Select/FilterDropdown.vue";
import InputLabel from "@/Components/Select/InputLabel.vue";
import InputError from "@/Components/Input/InputError.vue";
import TextInput from "@/Components/Input/TextInput.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import SecondaryButton from "@/Components/Button/SecondaryButton.vue";
import { usePenandatanganSurat, type JenisSuratPenandatangan } from "./composables/usePenandatanganSurat";

const props = defineProps<{
    jenisSurat: JenisSuratPenandatangan[];
    csrfToken: string;
}>();

const { form, selected, jenisOptions, selectJenis, submit } = usePenandatanganSurat(props.jenisSurat);

const previewForm = ref<HTMLFormElement | null>(null);

const previewAction = stafPath("/penandatangan-surat/preview");

const catatan = computed(() => selected.value?.catatan ?? null);

const preview = () => previewForm.value?.submit();
</script>

<template>
    <Head title="Master Data - Penandatangan Surat" />

    <AdminLayout>
        <div class="font-sans space-y-5">
            <PageHero
                breadcrumb="Master Data › Penandatangan Surat"
                title="Penandatangan Surat"
                subtitle="Kelola data penandatangan yang dicetak pada surat dan dokumen PDF."
            />

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-[280px_minmax(0,1fr)] lg:items-start">
                <!-- Kiri: kotak pilihan jenis surat + catatan -->
                <aside class="rounded-lg border border-gray-300 p-4 dark:border-gray-700">
                    <InputLabel for="jenis-surat" value="Jenis Surat" />
                    <FilterDropdown
                        id="jenis-surat"
                        :model-value="form.jenis_surat"
                        :options="jenisOptions"
                        no-min-width
                        class="mt-1.5 w-full text-[13px]"
                        @update:model-value="selectJenis"
                    />

                    <p v-if="catatan" class="mt-3 text-[12px] italic leading-relaxed text-red-600 dark:text-red-400">{{ catatan }}</p>
                </aside>

                <!-- Kanan: data penandatangan -->
                <div class="min-w-0 space-y-6">
                    <section
                        v-for="(slot, index) in form.slots"
                        :key="slot.tipe"
                        class="min-w-0 rounded-lg border border-gray-300 p-4 sm:p-5 dark:border-gray-700"
                    >
                        <h2 class="mb-4 text-base font-semibold text-gray-800 dark:text-white/90">
                            {{ selected?.slots[index]?.label ?? slot.tipe }}
                        </h2>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-12">
                            <div class="sm:col-span-2 xl:col-span-5">
                                <InputLabel :for="`jabatan-${slot.tipe}`" value="Jabatan" required />
                                <TextInput
                                    :id="`jabatan-${slot.tipe}`"
                                    v-model="form.slots[index].jabatan"
                                    type="text"
                                    class="mt-1.5 block w-full text-[13px]"
                                    placeholder="Contoh: Kepala Laboratorium"
                                />
                                <InputError :message="form.errors[`slots.${index}.jabatan`]" />
                            </div>

                            <div class="xl:col-span-4">
                                <InputLabel :for="`nama-${slot.tipe}`" value="Nama" required />
                                <TextInput
                                    :id="`nama-${slot.tipe}`"
                                    v-model="form.slots[index].nama"
                                    type="text"
                                    class="mt-1.5 block w-full text-[13px]"
                                    placeholder="Nama lengkap"
                                />
                                <InputError :message="form.errors[`slots.${index}.nama`]" />
                            </div>

                            <div class="xl:col-span-3">
                                <InputLabel :for="`nip-${slot.tipe}`" value="NIP" />
                                <TextInput
                                    :id="`nip-${slot.tipe}`"
                                    v-model="form.slots[index].nip"
                                    type="text"
                                    class="mt-1.5 block w-full text-[13px]"
                                    placeholder="Boleh dikosongkan"
                                />
                                <InputError :message="form.errors[`slots.${index}.nip`]" />
                            </div>

                            <div v-if="selected?.slots[index]?.memakai_alamat" class="sm:col-span-2 xl:col-span-12">
                                <InputLabel :for="`alamat-${slot.tipe}`" value="Alamat" />
                                <TextInput
                                    :id="`alamat-${slot.tipe}`"
                                    v-model="form.slots[index].alamat"
                                    type="text"
                                    class="mt-1.5 block w-full text-[13px]"
                                    placeholder="Alamat lengkap"
                                />
                                <InputError :message="form.errors[`slots.${index}.alamat`]" />
                            </div>
                        </div>
                    </section>

                    <!-- Aksi -->
                    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <SecondaryButton type="button" class="w-full sm:w-auto" @click="preview">
                            <Eye class="size-4" aria-hidden="true" />
                            Preview PDF
                        </SecondaryButton>

                        <PrimaryButton type="button" class="w-full sm:w-auto" :disabled="form.processing" :show-icon="true" @click="submit">
                            {{ form.processing ? "Menyimpan..." : "Simpan" }}
                        </PrimaryButton>
                    </div>
                </div>
            </div>
        </div>

        <form ref="previewForm" method="post" :action="previewAction" target="_blank" class="hidden">
            <input type="hidden" name="_token" :value="csrfToken" />
            <input type="hidden" name="jenis_surat" :value="form.jenis_surat" />

            <template v-for="(slot, index) in form.slots" :key="`preview-${slot.tipe}`">
                <input type="hidden" :name="`slots[${index}][tipe]`" :value="slot.tipe" />
                <input type="hidden" :name="`slots[${index}][nama]`" :value="slot.nama" />
                <input type="hidden" :name="`slots[${index}][nip]`" :value="slot.nip" />
                <input type="hidden" :name="`slots[${index}][jabatan]`" :value="slot.jabatan" />
                <input type="hidden" :name="`slots[${index}][alamat]`" :value="slot.alamat" />
            </template>
        </form>
    </AdminLayout>
</template>
