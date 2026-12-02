// Shared Vitest setup. jsdom lacks a few browser APIs that Radix and Sonner call.
import { configure } from '@testing-library/dom';
import '../i18n';

// findBy* and waitFor wait up to 5 s (default 1 s): a lazy-loaded page can take that long to
// arrive the first time when many test files run in parallel.
configure({ asyncUtilTimeout: 5_000 });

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
