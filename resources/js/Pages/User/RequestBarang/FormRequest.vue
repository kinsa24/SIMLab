<script setup lang="ts">
import { computed, ref } from "vue";
import InputLabel from "@/Components/Select/InputLabel.vue";
import InputError from "@/Components/Input/InputError.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import SecondaryButton from "@/Components/Button/SecondaryButton.vue";
import AlertCard from "@/Components/Card/AlertCard.vue";
import ConfirmDialog from "@/Components/Modal/ConfirmDialog.vue";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/Components/Select";
import { useRequestBarang, type OpsiJenis, type OpsiKebutuhan } from "./composables/useRequestBarang";
import FotoUpload from "./FotoUpload.vue";

const props = defineProps<{
    jenisOptions: OpsiJenis[];
    kebutuhanOptions: OpsiKebutuhan[];
}>();

const {
    form,
    jenisOptions,
    kebutuhanOptions,
    serupa,
    adaSerupa,
    butuhMataKuliah,
    fotoError,
    fotoPreview,
    pilihFoto,
    hapusFoto,
    kosongkanForm,
    submit,
} = useRequestBarang(props.jenisOptions, props.kebutuhanOptions);

const INPUT_CLASS =
    "mt-1.5 block w-full rounded-lg border border-input bg-muted px-3 py-2 text-sm text-foreground transition-colors placeholder:text-muted-foreground focus:border-primary focus:outline-none focus:ring-0";
const TEXTAREA_CLASS = `${INPUT_CLASS} resize-none`;

const namaSerupa = computed(() => serupa.value.map((s) => s.nama_barang).join(", "));

const konfirmasiBatal = ref(false);
</script>

<template>
    <section class="min-w-0 space-y-4 rounded-xl border border-border bg-card p-4 sm:p-5">
        <!-- <div>
            <h2 class="text-sm font-semibold text-foreground">Ajukan barang baru</h2>
            <p class="mt-0.5 text-xs text-muted-foreground">Isi data barang yang belum ada di katalog. Admin meninjau tiap request.</p>
        </div> -->

        <form novalidate class="space-y-4" @submit.prevent="submit">
            <div class="grid grid-cols-1 gap-x-6 gap-y-4 lg:grid-cols-2">
                <!-- KIRI: data input -->
                <div class="min-w-0 space-y-4">
                    <!-- Nama barang -->
                    <div>
                        <InputLabel for="nama_barang" value="Nama Barang" required />
                        <input
                            id="nama_barang"
                            v-model="form.nama_barang"
                            type="text"
                            maxlength="150"
                            autocomplete="off"
                            placeholder="Contoh: Sensor suhu DHT22"
                            :class="INPUT_CLASS"
                        />
                        <InputError :message="form.errors.nama_barang" />

                        <AlertCard v-if="adaSerupa" variant="amber" rounded="xl" padding="p-3" class="mt-3 text-xs">
                            Barang serupa sudah ada di katalog: <strong>{{ namaSerupa }}</strong
                            >. Cek dulu sebelum mengirim.
                        </AlertCard>
                    </div>

                    <!-- Spesifikasi -->
                    <div>
                        <InputLabel for="spesifikasi" required>
                            Spesifikasi
                            <!-- <span class="ml-1 text-xs font-normal text-muted-foreground">(opsional)</span> -->
                        </InputLabel>
                        <textarea
                            id="spesifikasi"
                            v-model="form.spesifikasi"
                            rows="2"
                            maxlength="255"
                            placeholder="Contoh: tegangan 3,3 sampai 5 V, akurasi 0,5 derajat C"
                            :class="TEXTAREA_CLASS"
                        />
                        <InputError :message="form.errors.spesifikasi" />
                    </div>

                    <!-- Jenis | Jumlah -->
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <InputLabel for="jenis_id" value="Jenis" required />
                            <Select v-model="form.jenis_id">
                                <SelectTrigger id="jenis_id" class="mt-1.5 !text-sm bg-muted dark:bg-muted">
                                    <SelectValue placeholder="Pilih jenis" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem v-for="opt in jenisOptions" :key="opt.value" :value="opt.value" class="text-xs">
                                        {{ opt.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="form.errors.jenis_id" />
                        </div>

                        <div>
                            <InputLabel for="jumlah" value="Jumlah" required />
                            <input
                                id="jumlah"
                                v-model.number="form.jumlah"
                                type="number"
                                min="1"
                                inputmode="numeric"
                                :class="INPUT_CLASS"
                            />
                            <InputError :message="form.errors.jumlah" />
                        </div>
                    </div>

                    <!-- Kebutuhan | Mata kuliah (khusus praktikum) -->
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <InputLabel for="kebutuhan" value="Kebutuhan" required />
                            <Select v-model="form.kebutuhan">
                                <SelectTrigger id="kebutuhan" class="mt-1.5 !text-sm bg-muted dark:bg-muted">
                                    <SelectValue placeholder="Pilih kebutuhan" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem v-for="opt in kebutuhanOptions" :key="opt.value" :value="opt.value" class="text-xs">
                                        {{ opt.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="form.errors.kebutuhan" />
                        </div>

                        <div v-if="butuhMataKuliah">
                            <InputLabel for="mata_kuliah" value="Mata Kuliah" required />
                            <input
                                id="mata_kuliah"
                                v-model="form.mata_kuliah"
                                type="text"
                                maxlength="100"
                                autocomplete="off"
                                placeholder="Contoh: Elektronika Dasar"
                                :class="INPUT_CLASS"
                            />
                            <InputError :message="form.errors.mata_kuliah" />
                        </div>
                    </div>
                </div>

                <!-- KANAN: keterangan + foto -->
                <div class="min-w-0 space-y-4">
                    <!-- Keterangan -->
                    <div>
                        <InputLabel for="keterangan" required>
                            Keterangan
                            <!-- <span class="ml-1 text-xs font-normal text-muted-foreground">(opsional)</span> -->
                        </InputLabel>
                        <textarea
                            id="keterangan"
                            v-model="form.keterangan"
                            rows="5"
                            maxlength="2000"
                            placeholder="Tujuan pemakaian atau catatan tambahan"
                            :class="TEXTAREA_CLASS"
                        />
                        <InputError :message="form.errors.keterangan" />
                    </div>

                    <!-- Foto barang -->
                    <FotoUpload
                        :file="form.foto"
                        :preview="fotoPreview"
                        :error="fotoError ?? form.errors.foto ?? null"
                        @change="pilihFoto"
                        @remove="hapusFoto()"
                    />
                </div>
            </div>

            <!-- Aksi -->
            <div class="flex flex-col-reverse gap-2 border-t border-border pt-4 sm:flex-row sm:justify-end">
                <SecondaryButton type="button" :disabled="form.processing" @click="konfirmasiBatal = true"> Batal </SecondaryButton>

                <PrimaryButton
                    :disabled="form.processing"
                    :show-icon="true"
                    class="bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] !text-white transition hover:brightness-110"
                >
                    {{ form.processing ? "Mengirim..." : "Kirim usulan" }}
                </PrimaryButton>
            </div>
        </form>

        <ConfirmDialog
            v-model:open="konfirmasiBatal"
            title="Kosongkan form?"
            description="Isian yang belum dikirim akan dihapus."
            confirm-label="Ya, Kosongkan"
            cancel-label="Tidak"
            danger
            @confirm="kosongkanForm()"
        />
    </section>
</template>
