// Guards the admin's Persian/RTL rules (CLAUDE.md rules 3 and 4):
//  1. source files must not use physical Tailwind utilities (ml-, mr-, pl-, pr-, left-, right-,
//     text-left, text-right, border-l/r, rounded-l/r): use ms-, me-, ps-, pe-, start-, end-,
//     text-start, text-end, border-s/e, rounded-s/e;
//  2. the built CSS must not load fonts or anything else from a remote URL.
// Usage: node scripts/ci/check-admin-rtl.mjs          (source check, part of `npm run lint`)
//        node scripts/ci/check-admin-rtl.mjs --build  (also checks public/build, after `vite build`)

import { existsSync, readdirSync, readFileSync, statSync } from 'node:fs';
import { extname, join, relative } from 'node:path';
import { fileURLToPath } from 'node:url';

const PHYSICAL_UTILITIES = [
    'm[lr]-',
    'p[lr]-',
    // `left-to-right` is prose, not a class.
    '(?:left|right)-(?!to-)',
    'text-(?:left|right)(?![\\w-])',
    'border-[lr](?:-|(?![\\w-]))',
    'rounded-(?:[lr]|[tb][lr])(?:-|(?![\\w-]))',
    'float-(?:left|right)(?![\\w-])',
    'clear-(?:left|right)(?![\\w-])',
    'space-x-',
    'divide-x(?:-|(?![\\w-]))',
];

// A utility is a whole class token: not part of a longer word or a hyphenated name such as
// `slide-in-from-left-2`; variants (`sm:`, `hover:`, `[&>*]:`) and a leading `-` are allowed.
const PHYSICAL = new RegExp(`(?<![\\w-])-?(?:${PHYSICAL_UTILITIES.join('|')})`, 'g');

/** Returns the physical utility classes found in a piece of source text. */
export function findPhysicalClasses(source) {
    const found = [];
    for (const match of source.matchAll(PHYSICAL)) {
        const end = source.slice(match.index).search(/[\s"'`)}\]]/);
        found.push(source.slice(match.index, end === -1 ? undefined : match.index + end));
    }
    return found;
}

const REMOTE_URL = /(?:url\(\s*|@import\s+(?:url\(\s*)?)["']?(?:https?:)?\/\//gi;
const FONT_HOSTS =
    /fonts\.(?:googleapis|gstatic)\.com|use\.typekit\.net|fonts\.bunny\.net|cdn\.jsdelivr\.net/i;

/** Returns remote URLs (or font CDN hosts) that a built stylesheet would load. */
export function findRemoteFontUrls(css) {
    const found = [];
    for (const match of css.matchAll(REMOTE_URL)) {
        const end = css.slice(match.index).search(/[)\s;]/);
        found.push(css.slice(match.index, end === -1 ? undefined : match.index + end + 1));
    }
    for (const match of css.matchAll(new RegExp(FONT_HOSTS, 'gi'))) {
        found.push(match[0]);
    }
    return found;
}

function* walk(directory, extensions) {
    for (const entry of readdirSync(directory)) {
        const path = join(directory, entry);
        if (statSync(path).isDirectory()) {
            yield* walk(path, extensions);
        } else if (extensions.has(extname(path))) {
            yield path;
        }
    }
}

export function checkSource(root) {
    const problems = [];
    const sourceRoot = join(root, 'resources/admin');
    for (const file of walk(sourceRoot, new Set(['.ts', '.tsx', '.css', '.html']))) {
        const path = relative(root, file).replaceAll('\\', '/');
        // Fixtures break rules on purpose; the generated types hold no classes.
        if (
            path.includes('lint-fixtures') ||
            path.endsWith('.test.ts') ||
            path.endsWith('.test.tsx')
        ) {
            continue;
        }
        for (const found of findPhysicalClasses(readFileSync(file, 'utf8'))) {
            problems.push(
                `${path}: physical utility "${found}" (use a logical one: ms-, me-, ps-, pe-, start-, end-, text-start)`,
            );
        }
    }
    return problems;
}

export function checkBuild(root) {
    const problems = [];
    const assets = join(root, 'public/build/assets');
    if (!existsSync(assets)) {
        return ['public/build/assets is missing: run `npm run build` first'];
    }
    for (const file of walk(assets, new Set(['.css']))) {
        for (const found of findRemoteFontUrls(readFileSync(file, 'utf8'))) {
            problems.push(
                `${relative(root, file).replaceAll('\\', '/')}: remote URL "${found}" (self-host it)`,
            );
        }
    }
    // Self-hosted Vazirmatn must actually ship.
    const fonts = [...walk(assets, new Set(['.woff2']))].filter((f) => /vazirmatn/i.test(f));
    if (fonts.length === 0) {
        problems.push('public/build/assets has no Vazirmatn .woff2 (the font is not self-hosted)');
    }
    return problems;
}

if (process.argv[1] === fileURLToPath(import.meta.url)) {
    const root = fileURLToPath(new URL('../../', import.meta.url));
    const problems = [
        ...checkSource(root),
        ...(process.argv.includes('--build') ? checkBuild(root) : []),
    ];
    if (problems.length > 0) {
        console.error(problems.join('\n'));
        process.exit(1);
    }
    console.log('Admin RTL checks passed.');
}
