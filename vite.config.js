import { defineConfig, loadEnv } from "vite";
import laravel from "laravel-vite-plugin";
import vue from "@vitejs/plugin-vue";
import path from "path";

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), "");

    // Dev server hanya mendengarkan di localhost secara bawaan. Isi VITE_DEV_HOST
    // (mis. IP LAN komputer ini) bila `npm run dev` perlu diakses dari perangkat
    // lain;  alamat itu juga dipakai untuk HMR agar tidak tertulis 0.0.0.0.
    const devHost = env.VITE_DEV_HOST;

    return {
        server: {
            host: devHost || "localhost",
            port: 5173,
            ...(devHost ? { hmr: { host: devHost } } : {}),
        },
        plugins: [
            laravel({
                input: ["resources/css/app.css", "resources/js/app.ts"],
                refresh: true,
            }),
            vue({
                template: {
                    transformAssetUrls: {
                        base: null,
                        includeAbsolute: false,
                    },
                },
            }),
        ],
        resolve: {
            alias: {
                "@": path.resolve(import.meta.dirname, "resources/js"),
            },
        },
    };
});
