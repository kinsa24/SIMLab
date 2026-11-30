// Salin teks ke clipboard.
// Clipboard API hanya tersedia di secure context (HTTPS/localhost),
// sedangkan aplikasi bisa diakses lewat HTTP LAN. Karena itu ada
// fallback textarea + execCommand agar tombol "Salin" tetap bekerja.

export async function salinTeks(teks: string): Promise<boolean> {
    try {
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(teks);

            return true;
        }
    } catch {
        // Lanjut ke fallback di bawah.
    }

    try {
        const area = document.createElement("textarea");
        area.value = teks;
        area.setAttribute("readonly", "");
        area.style.position = "fixed";
        area.style.top = "0";
        area.style.left = "0";
        area.style.opacity = "0";

        document.body.appendChild(area);
        area.select();

        const berhasil = document.execCommand("copy");

        document.body.removeChild(area);

        return berhasil;
    } catch {
        return false;
    }
}
