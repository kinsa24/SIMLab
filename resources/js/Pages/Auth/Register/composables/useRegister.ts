import { ref } from "vue";
import { useForm } from "@inertiajs/vue3";

interface RegisterForm {
    identifier: string;
    nama_lengkap: string;
    email: string;
    prodi: string;
    password: string;
    password_confirmation: string;
    captcha: string;
}

export function useRegister() {
    const form = useForm<RegisterForm>({
        identifier: "",
        nama_lengkap: "",
        email: "",
        prodi: "",
        password: "",
        password_confirmation: "",
        captcha: "",
    });

    const captchaSrc = ref(`/captcha/default?${Date.now()}`);

    const refreshCaptcha = () => {
        captchaSrc.value = `/captcha/default?${Date.now()}`;
    };

    const validate = (): boolean => {
        form.clearErrors();

        if (!form.identifier.trim()) {
            form.setError("identifier", "NIM wajib diisi.");
        }

        if (!form.nama_lengkap.trim()) {
            form.setError("nama_lengkap", "Nama lengkap wajib diisi.");
        }

        if (!form.email.trim()) {
            form.setError("email", "Email wajib diisi.");
        } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email.trim())) {
            form.setError("email", "Format email tidak valid.");
        }

        if (!form.prodi) {
            form.setError("prodi", "Prodi wajib diisi.");
        }

        if (!form.password) {
            form.setError("password", "Password wajib diisi.");
        } else if (form.password.length < 8) {
            form.setError("password", "Password minimal 8 karakter.");
        } else if (!/[0-9]/.test(form.password)) {
            form.setError("password", "Password harus mengandung minimal 1 angka.");
        } else if (!/[a-z]/.test(form.password) || !/[A-Z]/.test(form.password)) {
            form.setError("password", "Password harus mengandung huruf besar dan huruf kecil.");
        }

        if (!form.password_confirmation) {
            form.setError("password_confirmation", "Konfirmasi password wajib diisi.");
        } else if (form.password !== form.password_confirmation) {
            form.setError("password_confirmation", "Konfirmasi password tidak cocok.");
        }

        if (!form.captcha.trim()) {
            form.setError("captcha", "Kode captcha wajib diisi.");
        }

        return Object.keys(form.errors).length === 0;
    };

    const submit = () => {
        if (!validate()) {
            return;
        }

        form.post("/register", {
            onError: (errors) => {
                form.captcha = "";
                refreshCaptcha();

                // Captcha salah: data password tetap. Password salah: kosongkan.
                if (errors.password) {
                    form.reset("password", "password_confirmation");
                } else if (errors.password_confirmation) {
                    form.reset("password_confirmation");
                }
            },
        });
    };

    return {
        form,
        submit,
        captchaSrc,
        refreshCaptcha,
    };
}
