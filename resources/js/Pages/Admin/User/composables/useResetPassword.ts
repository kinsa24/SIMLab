import { onBeforeUnmount, ref } from "vue";
import { toast } from "vue-sonner";
import { firstErrorMessage, postJson, type ApiPayload } from "@/lib/http";
import { salinTeks } from "@/lib/clipboard";
import type { User } from "@/types/models";

export type ResetPasswordRole = "mahasiswa" | "dosen" | "laboran";

interface ResetPasswordResponse extends ApiPayload {
    password: string;
}

// Reset password akun user oleh admin.
// Password sementara hanya disimpan di memori (ref) dan dikirim
// lewat respons JSON — tidak lewat flash/props Inertia.

export function useResetPassword(role: ResetPasswordRole) {
    const target = ref<User | null>(null);
    const showConfirm = ref(false);
    const showResult = ref(false);
    const processing = ref(false);
    const password = ref<string | null>(null);
    const copied = ref(false);
    let copiedTimer: ReturnType<typeof setTimeout> | undefined;

    const open = (user: User) => {
        target.value = user;
        password.value = null;
        copied.value = false;
        showConfirm.value = true;
    };

    const cancel = () => {
        if (processing.value) {
            return;
        }

        showConfirm.value = false;
        target.value = null;
    };

    const close = () => {
        showResult.value = false;
        password.value = null;
        copied.value = false;
        target.value = null;
    };

    const confirm = async () => {
        const user = target.value;

        if (!user || processing.value) {
            return;
        }

        processing.value = true;

        try {
            const data = await postJson<ResetPasswordResponse>(
                `/admin/users/${role}/${user.id}/reset-password`,
                new FormData(),
            );

            password.value = data.password;
            showConfirm.value = false;
            showResult.value = true;

            toast.success("Password direset", { description: data.message });
        } catch (error) {
            toast.error("Gagal reset password", {
                description: firstErrorMessage(error, "Terjadi kesalahan. Coba lagi."),
            });
        } finally {
            processing.value = false;
        }
    };

    const copy = async () => {
        if (!password.value) {
            return;
        }

        if (!(await salinTeks(password.value))) {
            toast.error("Gagal menyalin", {
                description: "Salin password secara manual.",
            });

            return;
        }

        copied.value = true;
        clearTimeout(copiedTimer);
        copiedTimer = setTimeout(() => {
            copied.value = false;
        }, 2000);
    };

    onBeforeUnmount(() => clearTimeout(copiedTimer));

    return {
        target,
        showConfirm,
        showResult,
        processing,
        password,
        copied,
        open,
        cancel,
        close,
        confirm,
        copy,
    };
}
