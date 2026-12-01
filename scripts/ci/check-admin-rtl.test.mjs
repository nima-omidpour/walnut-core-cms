import { describe, expect, it } from 'vitest';
import { findPhysicalClasses, findRemoteFontUrls } from './check-admin-rtl.mjs';

describe('physical Tailwind utilities', () => {
    it.each([
        'ml-2',
        'mr-4',
        'pl-3',
        'pr-1',
        'left-0',
        'right-2',
        'text-left',
        'text-right',
        'border-l',
        'border-r-2',
        'rounded-l-md',
        'rounded-tr-lg',
        'space-x-2',
        '-ml-1',
        'sm:pl-4',
        'hover:text-right',
        'float-left',
    ])('flags %s', (utility) => {
        // Variants (`sm:`, `hover:`) are not part of what is reported.
        const bare = utility.split(':').pop();
        expect(findPhysicalClasses(`<div className="flex ${utility} p-1">`)).toEqual([bare]);
    });

    it('does not mistake prose for classes', () => {
        expect(findPhysicalClasses('// right-to-left, and left-to-right.')).toEqual([]);
    });

    it.each([
        'ms-2',
        'me-4',
        'ps-3',
        'pe-1',
        'start-0',
        'end-2',
        'text-start',
        'text-end',
        'border-s',
        'border-e-2',
        'rounded-s-md',
        'rounded-ee-lg',
        'slide-in-from-left-2',
        'data-[side=left]:animate-in',
        'mb-2',
        'mt-4',
        'px-3',
        'overflow-hidden',
    ])('allows %s', (utility) => {
        expect(findPhysicalClasses(`<div className="flex ${utility} p-1">`)).toEqual([]);
    });

    it('finds every offender in a file', () => {
        expect(
            findPhysicalClasses('<a className="ml-2 pr-3" /><b className={cn("left-1")} />'),
        ).toEqual(['ml-2', 'pr-3', 'left-1']);
    });
});

describe('remote URLs in built CSS', () => {
    it.each([
        '@import url(https://fonts.googleapis.com/css2?family=Vazirmatn);',
        '@import "https://fonts.googleapis.com/css";',
        '@font-face{src:url(https://fonts.gstatic.com/s/x.woff2)}',
        '@font-face{src:url("//cdn.example.com/x.woff2")}',
        '.a{background:url( http://example.com/a.png )}',
    ])('flags %s', (css) => {
        expect(findRemoteFontUrls(css).length).toBeGreaterThan(0);
    });

    it.each([
        '@font-face{src:url(/build/assets/Vazirmatn-abc.woff2) format("woff2")}',
        '.a{background:url(data:image/svg+xml;base64,AAAA)}',
        '/*! tailwindcss v4 | MIT License | https://tailwindcss.com */.a{color:red}',
    ])('allows %s', (css) => {
        expect(findRemoteFontUrls(css)).toEqual([]);
    });
});
