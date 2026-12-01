// Shared Vitest setup. jsdom lacks a few browser APIs that Radix and Sonner call.
import '../i18n';

if (typeof window !== 'undefined') {
    if (typeof window.matchMedia !== 'function') {
        window.matchMedia = (query: string) =>
            ({
                matches: false,
                media: query,
                onchange: null,
                addEventListener: () => {},
                removeEventListener: () => {},
                addListener: () => {},
                removeListener: () => {},
                dispatchEvent: () => false,
            }) as MediaQueryList;
    }

    const proto = window.HTMLElement.prototype;
    proto.hasPointerCapture ??= () => false;
    proto.setPointerCapture ??= () => {};
    proto.releasePointerCapture ??= () => {};
    proto.scrollIntoView ??= () => {};

    window.ResizeObserver ??= class {
        observe() {}
        unobserve() {}
        disconnect() {}
    };
}
