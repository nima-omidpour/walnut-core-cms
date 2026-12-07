// Enforces the admin's initial-load budget (CLAUDE.md rule 6, docs/05): the gzipped JavaScript and
// CSS the browser must fetch before the first screen, that is the entry and everything it imports
// statically. Screens loaded on demand and the font are not counted.
// Usage: node scripts/ci/check-bundle-budget.mjs   (after `npm run build`)

import { existsSync, readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { gzipSync } from 'node:zlib';

const ENTRY = 'resources/admin/main.tsx';
const BUDGET_KB = 250;

const build = fileURLToPath(new URL('../../public/build/', import.meta.url));
if (!existsSync(`${build}manifest.json`)) {
    console.error('public/build/manifest.json is missing: run `npm run build` first');
    process.exit(1);
}

const manifest = JSON.parse(readFileSync(`${build}manifest.json`, 'utf8'));
if (manifest[ENTRY] === undefined) {
    console.error(`The build manifest has no entry "${ENTRY}"`);
    process.exit(1);
}

const files = new Set();
const seen = new Set();
function collect(key) {
    if (seen.has(key)) {
        return;
    }
    seen.add(key);
    const chunk = manifest[key];
    files.add(chunk.file);
    (chunk.css ?? []).forEach((file) => files.add(file));
    (chunk.imports ?? []).forEach(collect);
}
collect(ENTRY);

let total = 0;
for (const file of files) {
    const size = gzipSync(readFileSync(build + file)).length;
    total += size;
    console.log(`${(size / 1024).toFixed(1).padStart(8)} KB  ${file}`);
}

const kb = total / 1024;
const summary = `Admin initial load: ${kb.toFixed(1)} KB gzipped (budget ${BUDGET_KB} KB).`;
if (kb > BUDGET_KB) {
    console.error(`${summary} Load code on demand or drop a dependency.`);
    process.exit(1);
}
console.log(summary);
