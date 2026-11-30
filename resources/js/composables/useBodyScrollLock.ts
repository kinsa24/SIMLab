import { onBeforeUnmount, toValue, watch, type MaybeRefOrGetter } from "vue";

const isBrowser = typeof window !== "undefined" && typeof document !== "undefined";

let lockCount = 0;

function isScrollable(element: Element): boolean {
    const style = window.getComputedStyle(element);
    const canScrollY =
        style.overflowY === "scroll" ||
        style.overflowY === "overlay" ||
        (style.overflowY === "auto" && element.scrollHeight > element.clientHeight);
    const canScrollX =
        style.overflowX === "scroll" ||
        style.overflowX === "overlay" ||
        (style.overflowX === "auto" && element.scrollWidth > element.clientWidth);

    return canScrollY || canScrollX;
}

function isInsideScrollable(target: EventTarget | null): boolean {
    let element = target instanceof Element ? target : null;

    while (element && element !== document.body && element !== document.documentElement) {
        if (isScrollable(element)) return true;
        element = element.parentElement;
    }

    return false;
}

function handleTouchMove(event: TouchEvent) {
    if (event.touches.length > 1 || isInsideScrollable(event.target)) return;
    if (event.cancelable) event.preventDefault();
}

function lockBody() {
    if (!isBrowser) return;

    lockCount += 1;
    if (lockCount > 1) return;

    const scrollbarWidth = Math.max(
        0,
        window.innerWidth - document.documentElement.clientWidth,
    );
    const currentPaddingRight =
        Number.parseFloat(window.getComputedStyle(document.body).paddingRight) || 0;

    document.body.style.setProperty(
        "--body-scroll-lock-padding-right",
        `${currentPaddingRight + scrollbarWidth}px`,
    );
    document.body.classList.add("body-scroll-locked");
    document.addEventListener("touchmove", handleTouchMove, {
        passive: false,
        capture: true,
    });
}

function unlockBody() {
    if (!isBrowser || lockCount === 0) return;

    lockCount -= 1;
    if (lockCount > 0) return;

    document.removeEventListener("touchmove", handleTouchMove, true);
    document.body.classList.remove("body-scroll-locked");
    document.body.style.removeProperty("--body-scroll-lock-padding-right");
}

export function useBodyScrollLock(active: MaybeRefOrGetter<boolean>) {
    let locked = false;

    function acquire() {
        if (locked) return;
        locked = true;
        lockBody();
    }

    function release() {
        if (!locked) return;
        locked = false;
        unlockBody();
    }

    watch(
        () => toValue(active),
        (value) => {
            if (value) acquire();
            else release();
        },
        { immediate: true },
    );

    onBeforeUnmount(release);
}
