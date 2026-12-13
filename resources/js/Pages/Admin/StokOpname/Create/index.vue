<script setup lang="ts">
import { computed, ref } from "vue";
import AdminLayout from "@/Layouts/AdminLayouts/index.vue";
import { Head, Link } from "@inertiajs/vue3";
import { ArrowLeft, Save } from "lucide-vue-next";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import SecondaryButton from "@/Components/Button/SecondaryButton.vue";
import ConfirmDialog from "@/Components/Modal/ConfirmDialog.vue";
import PageHero from "@/Components/Hero/PageHero.vue";
import { useStokOpnameCreate, type KegiatanInfo, type SumberPengadaanOption } from "../composables/useStokOpnameCreate";
import TabNav from "../TabNav.vue";
import IdentityFilters from "./IdentityFilters.vue";
import ItemsTable from "./ItemsTable.vue";
import ItemsTableBekas from "./ItemsTableBekas.vue";
import type { Barang, Laboratorium } from "@/types/models";

const props = defineProps<{
    barangs: Barang[];
    laboratoriums: Laboratorium[];
    terpinjamMap: Record<string, number>;
    stokBekasMap: Record<string, number>;
    sumberPengadaans: SumberPengadaanOption[];
    kegiatan: KegiatanInfo | null;
    labTerpakai: number[];
}>();

const {
    form,
    laboratoriums,
    kegiatanLocked,
    sumberKurang,
    buildItems,
    filteredItems,
    bekasItems,
    bekasFilteredItems,
    search,
    bekasSearch,
    isSubmitting,
    hasChanges,
    showConfirmDialog,
    requestFinalize,
    confirmFinalize,
    requestProgress,
    showLeaveDialog,
    confirmLeave,
    cancelLeave,
} = useStokOpnameCreate(props.barangs, props.laboratoriums, props.terpinjamMap, props.stokBekasMap, props.kegiatan);

const kembaliHref = props.kegiatan ? stafPath(`/admin/stok-opname/kegiatan/${props.kegiatan.id}`) : stafPath("/admin/stok-opname");

// Tab Barang Baru / Barang Sisa
const activeTab = ref<"pengadaan" | "bekas">("pengadaan");

// Sumber pengadaan: nilai form disimpan sebagai sumber + periode (teks),
// dropdown memakai indeks opsi supaya bisa bolak-balik dengan mudah.
const sumberOptions = computed(() => props.sumberPengadaans.map((sumber, index) => ({ id: index, label: sumber.nama })));

const sumberIndex = computed(() => {
    const index = props.sumberPengadaans.findIndex((s) => (s.sumber ?? "") === form.sumber && s.periode === form.periode);

    return index === -1 ? "" : index;
});

const sumberTerpilih = computed(() =>
    sumberIndex.value === "" ? null : props.sumberPengadaans[Number(sumberIndex.value)] ?? null,
);

/**
 * Laboratorium yang sudah diopname pada sumber terpilih tidak ditawarkan lagi.
 * Data ini dikirim server per pilihan sumber, jadi halaman Create umum juga
 * tahu lab mana yang sudah selesai di identitas tersebut.
 */
const labOptions = computed(() => {
    const terpakai = new Set<number>([
        ...props.labTerpakai,
        ...(sumberTerpilih.value?.lab_terpakai ?? []),
    ]);

    return props.laboratoriums
        .filter((lab) => !terpakai.has(lab.id))
        .map((lab) => ({ id: lab.id, label: lab.nama_lab }));
});

const sumberLabel = computed(() => {
    if (props.kegiatan?.nama) return props.kegiatan.nama;

    const bagian = `${form.sumber} ${form.periode}`.trim();

    return bagian === "" ? "-" : bagian;
});

function updateSumber(value: number | string) {
    if (value === "") {
        form.sumber = "";
        form.periode = "";
        form.kegiatan_id = "";
        return;
    }

    const sumber = props.sumberPengadaans[Number(value)];

    if (sumber) {
        form.sumber = sumber.sumber ?? "";
        form.periode = sumber.periode;

        // Sumber+periode yang sudah punya identitas: tempelkan opname ke kegiatan
        // itu, apa pun tanggal/jam yang dipilih — tiap laboratorium tetap bisa
        // memakai waktu opname sendiri tanpa membuat identitas baru.
        form.kegiatan_id = sumber.kegiatan_id ?? "";

        // Lab yang sudah dipakai pada sumber baru tidak boleh tetap terpilih.
        if (
            form.laboratorium_id !== "" &&
            !labOptions.value.some((lab) => lab.id === form.laboratorium_id)
        ) {
            form.laboratorium_id = "";
            buildItems();
        }
    }
}

function updateLaboratorium(value: number | string) {
    form.laboratorium_id = value === "" ? "" : Number(value);
    buildItems();
}

const labDipilih = computed(() => form.laboratorium_id !== "");
const adaAlat = computed(() => bekasItems.value.length > 0);
</script>

<template>
    <Head title="Stok Opname Baru" />

    <AdminLayout>
        <div class="font-sans space-y-6">
            <PageHero
                :breadcrumb="
                    props.kegiatan ? `Stok Opname › ${props.kegiatan.nama} › Tambah Laboratorium` : 'Stok Opname › Stok Opname Baru'
                "
                :parent-href="
                    props.kegiatan ? stafPath(`/admin/stok-opname/kegiatan/${props.kegiatan.id}`) : stafPath('/admin/stok-opname')
                "
                title="Stok Opname Baru"
                subtitle="Catat kondisi stok fisik terbaru per laboratorium."
            />

            <!-- Tab barang baru / barang sisa (tepat di bawah hero) -->
            <TabNav v-model="activeTab" />

            <form @submit.prevent class="space-y-6">
                <ItemsTable v-if="activeTab === 'pengadaan'" v-model:search="search" :form="form" :items="filteredItems">
                    <template #identity>
                        <IdentityFilters
                            :form="form"
                            :sumber-options="sumberOptions"
                            :sumber-index="sumberIndex"
                            :sumber-label="sumberLabel"
                            :kegiatan-locked="kegiatanLocked"
                            :lab-options="labOptions"
                            :tanggal-opname="form.tanggal_opname"
                            :tanggal-error="form.errors.tanggal_opname"
                            @update:sumber="updateSumber"
                            @update:laboratorium="updateLaboratorium"
                            @update:tanggal-opname="form.tanggal_opname = $event"
                        />
                    </template>
                </ItemsTable>

                <ItemsTableBekas
                    v-else
                    v-model:search="bekasSearch"
                    :form="form"
                    :items="bekasFilteredItems"
                    :ada-alat="adaAlat"
                    :lab-dipilih="labDipilih"
                >
                    <template #identity>
                        <IdentityFilters
                            :form="form"
                            :sumber-options="sumberOptions"
                            :sumber-index="sumberIndex"
                            :sumber-label="sumberLabel"
                            :kegiatan-locked="kegiatanLocked"
                            sumber-readonly
                            :lab-options="labOptions"
                            :tanggal-opname="form.tanggal_opname"
                            :tanggal-error="form.errors.tanggal_opname"
                            @update:sumber="updateSumber"
                            @update:laboratorium="updateLaboratorium"
                            @update:tanggal-opname="form.tanggal_opname = $event"
                        />
                    </template>
                </ItemsTableBekas>

                <!-- Tombol -->
                <div class="flex items-center justify-between gap-3">
                    <Link
                        :href="kembaliHref"
                        aria-label="Kembali"
                        class="inline-flex items-center gap-1.5 rounded-md bg-gray-200 px-3 py-2 text-xs font-semibold text-gray-700 transition duration-150 hover:bg-gray-300 sm:px-4 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700"
                    >
                        <ArrowLeft class="h-4 w-4" />
                        <span class="hidden sm:inline">Kembali</span>
                    </Link>

                    <div class="flex gap-3">
                        <SecondaryButton
                            type="button"
                            :disabled="isSubmitting || form.laboratorium_id === '' || sumberKurang"
                            @click="requestProgress"
                        >
                            <Save class="h-3 w-3" aria-hidden="true" />
                            {{ isSubmitting ? "Menyimpan..." : "Simpan Draft" }}
                        </SecondaryButton>

                        <PrimaryButton
                            :disabled="isSubmitting || form.laboratorium_id === '' || sumberKurang"
                            class="bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] !text-white transition hover:brightness-110"
                            @click="requestFinalize"
                        >
                            {{ isSubmitting ? "Menyimpan..." : "Finalisasi" }}
                        </PrimaryButton>
                    </div>
                </div>
            </form>
        </div>

        <!-- Dialog Konfirmasi Finalisasi -->
        <ConfirmDialog
            v-model:open="showConfirmDialog"
            title="Selesai Opname?"
            description="Opname akan difinalisasi. Stok sistem barang baru dan stok bekas alat akan disesuaikan mengikuti stok fisik yang dicatat."
            confirm-label="Ya, Selesai"
            @confirm="confirmFinalize"
        />

        <ConfirmDialog
            v-model:open="showLeaveDialog"
            title="Keluar dari halaman?"
            description="Data stok opname yang belum disimpan akan hilang. Yakin ingin meninggalkan halaman ini?"
            confirm-label="Ya, Keluar"
            @cancel="cancelLeave"
            @confirm="confirmLeave"
        />
    </AdminLayout>
</template>
