import { ref } from "vue";
import { useForm } from "@inertiajs/vue3";

interface LoginForm {
    identifier: string;
    password: string;
    captcha: string;
}

export function useLogin() {
    const form = useForm<LoginForm>({
        identifier: "",
        password: "",
        captcha: "",
    });

    const captchaSrc = ref(`/captcha/default?${Date.now()}`);

    const refreshCaptcha = () => {
        captchaSrc.value = `/captcha/default?${Date.now()}`;
    };

    const submit = () => {
        form.post("/login", {
            onError: (errors) => {
                form.captcha = "";
                refreshCaptcha();

                // Captcha salah: password tetap. Password salah: kosongkan.
                if (errors.password) {
                    form.reset("password");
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
