// LAPISAN FETCH
// Satu pintu untuk fetch ke endpoint web yang merespons
// format seragam `{ message, errors }` (lihat D7 di README).

/** Peta error validasi per field, sama dengan bentuk bawaan Laravel. */
export type ApiErrors = Record<string, string[]>;

export interface ApiPayload {
    message?: string;
    errors?: ApiErrors | null;
    [key: string]: unknown;
}

export class HttpError extends Error {
    readonly status: number;
    readonly errors: ApiErrors;

    constructor(message: string, status: number, errors: ApiErrors = {}) {
        super(message);
        this.name = "HttpError";
        this.status = status;
        this.errors = errors;
    }
}

/**
 * Header CSRF untuk fetch.
 *
 * Cookie `XSRF-TOKEN` berisi token ter-encrypt yang selalu di-refresh server
 * pada setiap respons, jadi dikirim sebagai `X-XSRF-TOKEN` (server mendecrypt
 * — lihat `PreventRequestForgery::getTokenFromRequest`). Fallback terakhir
 * memakai `<meta name="csrf-token">` (plain token) sebagai `X-CSRF-TOKEN`.
 */
export function getCsrfHeaders(): Record<string, string> {
    const fromCookie = document.cookie
        .split(";")
        .map((row) => row.trim())
        .find((row) => row.startsWith("XSRF-TOKEN="))
        ?.slice("XSRF-TOKEN=".length);

    if (fromCookie) {
        return { "X-XSRF-TOKEN": decodeURIComponent(fromCookie) };
    }

    const fromMeta = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;

    return fromMeta ? { "X-CSRF-TOKEN": fromMeta } : {};
}

/** Pesan pertama untuk toast: `errors.*` > `message` > `fallback`. */
export function firstErrorMessage(error: unknown, fallback: string): string {
    if (error instanceof HttpError) {
        const fromField = Object.values(error.errors ?? {}).flat()[0];

        if (fromField) return fromField;
        if (error.message) return error.message;

        return fallback;
    }

    if (error instanceof Error && error.message) return error.message;

    return fallback;
}

/**
 * Kirim JSON/FormData dengan header CSRF, `Accept: application/json`
 * dan `X-Requested-With: XMLHttpRequest`. Melempar `HttpError`
 * bila respons bukan 2xx atau bukan JSON.
 */
async function sendJson<T extends ApiPayload>(
    method: "POST" | "PUT",
    url: string,
    body: BodyInit,
): Promise<T> {
    const headers: Record<string, string> = {
        Accept: "application/json",
        "X-Requested-With": "XMLHttpRequest",
        ...getCsrfHeaders(),
    };

    // Body string dianggap JSON; FormData membawa Content-Type sendiri.
    if (typeof body === "string") {
        headers["Content-Type"] = "application/json";
    }

    const response = await fetch(url, {
        method,
        headers,
        body,
    });

    const isJson = (response.headers.get("content-type") ?? "").includes("application/json");
    const payload = (isJson ? await response.json().catch(() => ({})) : {}) as T;

    if (!response.ok) {
        // 419 = token kedaluwarsa: lempar error (caller menampilkan satu toast)
        // lalu muat ulang halaman agar token & data terbaru terbawa.
        if (response.status === 419) {
            window.setTimeout(() => window.location.reload(), 1500);
        }

        throw new HttpError(
            response.status === 419
                ? "Sesi berakhir. Halaman dimuat ulang…"
                : (payload.message ?? "Permintaan gagal diproses."),
            response.status,
            payload.errors ?? {},
        );
    }

    if (!isJson) {
        throw new HttpError("Permintaan gagal diproses.", response.status, {});
    }

    return payload;
}

/** POST JSON/FormData dengan header CSRF dan `Accept: application/json`. */
export async function postJson<T extends ApiPayload = ApiPayload>(
    url: string,
    body: BodyInit,
): Promise<T> {
    return sendJson<T>("POST", url, body);
}

/** PUT JSON/FormData, perilakunya sama dengan `postJson`. */
export async function putJson<T extends ApiPayload = ApiPayload>(
    url: string,
    body: BodyInit,
): Promise<T> {
    return sendJson<T>("PUT", url, body);
}

/**
 * GET JSON dengan `Accept: application/json`. Melempar `HttpError`
 * bila respons bukan 2xx atau bukan JSON (dipakai fetch data ringan,
 * mis. jejak audit).
 */
export async function getJson<T extends ApiPayload = ApiPayload>(
    url: string,
): Promise<T> {
    const response = await fetch(url, {
        headers: {
            Accept: "application/json",
            "X-Requested-With": "XMLHttpRequest",
        },
    });

    const isJson = (response.headers.get("content-type") ?? "").includes("application/json");
    const payload = (isJson ? await response.json().catch(() => ({})) : {}) as T;

    if (!response.ok) {
        throw new HttpError(
            payload.message ?? "Permintaan gagal diproses.",
            response.status,
            payload.errors ?? {},
        );
    }

    if (!isJson) {
        throw new HttpError("Permintaan gagal diproses.", response.status, {});
    }

    return payload;
}
