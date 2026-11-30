<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import AdminLayout from "@/Layouts/AdminLayouts/index.vue";
import PageHero from "@/Components/Hero/PageHero.vue";
import ProfileAvatarCard from "@/Components/Profile/ProfileAvatarCard.vue";
import InfoFormCard from "@/Components/Profile/InfoFormCard.vue";
import SecurityCard from "@/Components/Profile/SecurityCard.vue";
import SurfaceCard from "@/Components/Card/SurfaceCard.vue";
import { useProfil, type ProfilUser } from "@/composables/useProfil";
import { stafPath } from "@/lib/stafPath";

const props = defineProps<{
    user: ProfilUser;
}>();

// Halaman yang sama dipakai admin & laboran; simpan ke rute area yang aktif.
const {
    form,
    photoForm,
    editingPassword,
    bisaUbahIdentitas,
    labelIdentitas,
    tampilDeskripsiPassword,
    cancelEditPassword,
    onPhotoChange,
    removePhoto,
    photoUrl,
    submit,
} = useProfil(props.user, stafPath("/admin/profil"));
</script>

<template>
    <AdminLayout>
        <Head title="Profil" />

        <div class="font-sans space-y-6">
            <PageHero title="Profil" subtitle="Informasi akun dan keamanan akun kamu." variant="compact" />

            <div class="grid gap-6 lg:grid-cols-3">
                <!-- Kartu kiri: Avatar -->
                <SurfaceCard rounded="lg" padding="p-8" class="flex h-max flex-col items-center text-center">
                    <ProfileAvatarCard
                        :photo-url="photoUrl"
                        :name="user.nama_lengkap"
                        :sub="user.identifier"
                        :error="photoForm.errors.foto_profil"
                        @change="onPhotoChange"
                        @remove="removePhoto"
                    />
                </SurfaceCard>

                <!-- Kolom kanan: Info Pengguna + Security -->
                <form @submit.prevent="submit" class="space-y-6 lg:col-span-2">
                    <InfoFormCard :user="user" />

                    <SecurityCard
                        :form="form"
                        :editing-password="editingPassword"
                        :bisa-ubah-identitas="bisaUbahIdentitas"
                        :label-identitas="labelIdentitas"
                        :tampil-deskripsi-password="tampilDeskripsiPassword"
                        @edit-password="editingPassword = true"
                        @cancel="cancelEditPassword"
                    />
                </form>
            </div>
        </div>
    </AdminLayout>
</template>