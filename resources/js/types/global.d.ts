// Deklarasi global untuk fungsi route() dari Ziggy
// (disediakan runtime oleh directive @routes pada template Blade)
declare function route(
    name: string,
    params?: number | string | Record<string, unknown>,
    absolute?: boolean,
): string;

// Helper path area staf (lihat resources/js/lib/stafPath.ts). Dipasang ke
// window oleh app.ts supaya bisa dipakai lintas komponen tanpa impor.
declare function stafPath(path: string): string;
