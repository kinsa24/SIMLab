import { computed, ref } from "vue";
import { useForm } from "@inertiajs/vue3";
import { useUserRoute } from "@/composables/useUserRoute";
import { flashFailed } from "@/lib/flash";
import { validasiFoto } from "@/lib/foto";

// PROFIL AKUN: form ganti password + auto-save foto profil.
// Dipakai bersama oleh halaman user (mahasiswa/dosen) dan staf (admin/laboran).

/** Data minimal profil yang dibutuhkan kartu profil. */
export interface ProfilUser {
    role: string;
    nama_lengkap: string;
    identifier: string;
    email: string | null;
    foto_profil: string | null;
    prodi?: string | null;
}

/**
 * @param submitUrl URL rute simpan profil. Default mengikuti area user
 *   (mahasiswa/dosen); halaman staf mengirim path areanya sendiri.
 */
export function useProfil(user: ProfilUser, submitUrl?: string) {
    const to = useUserRoute();
    const url = submitUrl ?? to("profil");

    // Nama/NIM/NIP terkunci (non-editable). Identitas login (Email dosen,
    // username laboran/admin) dapat diubah lewat kolom `identitas`.
    const form = useForm({
        identitas: "",
        current_password: "",
        password: "",
        password_confirmation: "",
    });

    // Mahasiswa hanya dapat mengganti password (NIM tetap).
    const bisaUbahIdentitas = computed(() => user.role !== "mahasiswa");

    // Dosen login memakai Email; laboran/admin memakai Username.
    const labelIdentitas = computed(() =>
        user.role === "dosen" ? "Email Baru" : "Username Baru",
    );

    // Deskripsi pengingat password hanya untuk mahasiswa.
    const tampilDeskripsiPassword = computed(() => user.role === "mahasiswa");

    // Foto langsung disimpan saat dipilih/dihapus
    const photoForm = useForm({
        foto_profil: null as File | null,
        hapus_foto: false,
    });

    const photoPreview = ref<string | null>(null);
    const editingPassword = ref(false);

    function cancelEditPassword() {
        editingPassword.value = false;
        form.identitas = "";
        form.current_password = "";
        form.password = "";
        form.password_confirmation = "";
        form.clearErrors("identitas", "current_password", "password", "password_confirmation");
    }

    function clearPhotoPreview() {
        if (photoPreview.value) {
            URL.revokeObjectURL(photoPreview.value);
            photoPreview.value = null;
        }
    }

    function submitPhoto() {
        photoForm.post(url, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: (page) => {
                if (flashFailed(page)) {
                    return;
                }

                photoForm.reset("foto_profil", "hapus_foto");
                clearPhotoPreview();
            },
        });
    }

    function setPhoto(file: File) {
        clearPhotoPreview();
        photoForm.foto_profil = file;
        photoForm.hapus_foto = false;
        photoPreview.value = URL.createObjectURL(file);
        submitPhoto();
    }

    function onPhotoChange(e: Event) {
        const input = e.target as HTMLInputElement;
        const file = input.files?.[0];
        input.value = "";

        if (!file) {
            return;
        }

        const pesan = validasiFoto(file);

        if (pesan) {
            // Jangan unggah file yang pasti ditolak server.
            photoForm.clearErrors("foto_profil");
            photoForm.setError("foto_profil", pesan);
            return;
        }

        photoForm.clearErrors("foto_profil");
        setPhoto(file);
    }

    function removePhoto() {
        clearPhotoPreview();
        photoForm.foto_profil = null;
        photoForm.hapus_foto = true;
        submitPhoto();
    }

    const photoUrl = computed(() => {
        if (photoPreview.value) return photoPreview.value;
        if (photoForm.hapus_foto) return undefined;
        if (user.foto_profil) return user.foto_profil;
        return undefined;
    });

    function submit() {
        form.post(url, {
            preserveScroll: true,
            onSuccess: (page) => {
                if (flashFailed(page)) {
                    return;
                }

                form.reset("identitas", "current_password", "password", "password_confirmation");
            },
        });
    }

    return {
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
    };
}