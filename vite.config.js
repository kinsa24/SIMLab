import { defineConfig, loadEnv } from "vite";
import laravel from "laravel-vite-plugin";
import vue from "@vitejs/plugin-vue";
import path from "path";

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), "");

    // Host HMR hanya dipasang bila VITE_DEV_HOST diisi (mis. saat `npm run dev`
    // diakses dari perangkat lain di jaringan lokal). Kosong = perilaku bawaan.
    const devHost = env.VITE_DEV_HOST;

    return {
        server: {
            host: "0.0.0.0",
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