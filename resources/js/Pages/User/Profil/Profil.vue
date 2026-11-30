<script setup lang="ts">
import { Head } from "@inertiajs/vue3";

import UserLayout from "@/Layouts/UserLayouts/index.vue";
import PageHero from "@/Components/Hero/PageHero.vue";
import ProfileAvatarCard from "@/Components/Profile/ProfileAvatarCard.vue";
import SurfaceCard from "@/Components/Card/SurfaceCard.vue";
import InfoFormCard from "@/Components/Profile/InfoFormCard.vue";
import SecurityCard from "@/Components/Profile/SecurityCard.vue";
import { useProfil } from "@/composables/useProfil";
import type { User } from "@/types/models";

const props = defineProps<{
    user: User;
}>();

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
} = useProfil(props.user);
</script>

<template>
    <UserLayout>
        <Head title="Profil" />

        <div class="font-sans space-y-6">
            <PageHero title="Profil" subtitle="Informasi akun dan data pengguna kamu." variant="compact" />

            <div class="grid gap-6 lg:grid-cols-3">
                <!-- Kartu kiri: Avatar -->
                <SurfaceCard rounded="lg" padding="p-8" class="flex h-max flex-col items-center text-center">
                    <ProfileAvatarCard
                        :photo-url="photoUrl"
                        :name="user.nama_lengkap"
                        :sub="user.identifier"
                        :prodi="user.role === 'mahasiswa' ? (user.prodi ?? undefined) : undefined"
                        :error="photoForm.errors.foto_profil"
                        @change="onPhotoChange"
                        @remove="removePhoto"
                    />
                </SurfaceCard>

                <!-- Kolom kanan: Info Pengguna + Security -->
                <form @submit.prevent="submit" class="space-y-6 lg:col-span-2">
                    <!-- Info Pengguna -->
                    <InfoFormCard :user="user" />

                    <!-- Security -->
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
    </UserLayout>
</template>
