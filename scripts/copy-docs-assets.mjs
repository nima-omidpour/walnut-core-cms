// Copies the Scalar API reference bundle (MIT) into public/build so /docs/api works without
// any CDN (CLAUDE.md hard rule 3). Runs after `vite build`, which empties public/build.

import { copyFileSync, mkdirSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const source = join(root, 'node_modules/@scalar/api-reference/dist/browser/standalone.js');
const target = join(root, 'public/build/vendor/scalar/standalone.js');

mkdirSync(dirname(target), { recursive: true });
copyFileSync(source, target);

console.log('Copied the Scalar API reference to public/build/vendor/scalar/standalone.js');
