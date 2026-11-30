import type { Page } from "@inertiajs/core";

type FlashProps = { error?: string | null };

export function flashFailed(page: Page): boolean {
    const flash = page.props.flash as FlashProps | undefined;
    return Boolean(flash?.error);
}
