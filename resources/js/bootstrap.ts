import axios from "axios";
import Echo from "laravel-echo";
import Pusher from "pusher-js";

window.axios = axios;

window.axios.defaults.headers.common["X-Requested-With"] = "XMLHttpRequest";

window.Pusher = Pusher;

window.Echo = new Echo({
    broadcaster: "reverb",
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST ?? window.location.hostname,
    wsPort: import.meta.env.VITE_REVERB_PORT ?? 8080,
    wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
    forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? "http") === "https",
    enabledTransports: ["ws", "wss"],
});

// Kirim socket ID di setiap request agar broadcast bisa dikecualikan
// dari browser yang melakukan aksi (mencegah toast ganda / reload sendiri).
window.axios.interceptors.request.use((config) => {
    if (window.Echo && typeof window.Echo.socketId === "function") {
        const socketId = window.Echo.socketId();
        if (socketId) {
            // TODO: perketat tipe ini (headers axios bisa berupa AxiosHeaders)
            (config.headers as Record<string, string>)["X-Socket-ID"] = socketId;
        }
    }
    return config;
});
