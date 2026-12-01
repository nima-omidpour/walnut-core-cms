// Fails when a Composer or npm dependency (including dev dependencies) has a non-permissive licence.
// Run after `composer install` and `npm ci`.
//
// Reviewed exceptions go in scripts/ci/license-exceptions.json with a reason.

import { execFileSync } from 'node:child_process';
import { existsSync, readFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { isPermissive, isPermissiveList } from './license-policy.mjs';

const root = join(dirname(fileURLToPath(import.meta.url)), '..', '..');
const exceptions = JSON.parse(
    readFileSync(join(root, 'scripts/ci/license-exceptions.json'), 'utf8'),
);

const violations = [];
let checked = 0;

// An exception key ending in "*" matches every package whose name starts with the key.
function isException(list, name) {
    return Object.keys(list).some((key) =>
        key.endsWith('*') ? name.startsWith(key.slice(0, -1)) : key === name,
    );
}

function npmLicense(pkg) {
    if (typeof pkg.license === 'string') return pkg.license;
    if (pkg.license && typeof pkg.license.type === 'string') return pkg.license.type;
    if (Array.isArray(pkg.licenses)) {
        return pkg.licenses.map((entry) => entry.type ?? entry).join(' OR ');
    }
    return '';
}

// npm: every package recorded in package-lock.json that is installed in node_modules.
const lock = JSON.parse(readFileSync(join(root, 'package-lock.json'), 'utf8'));
for (const key of Object.keys(lock.packages ?? {})) {
    if (key === '') continue;
    const manifest = join(root, key, 'package.json');
    if (!existsSync(manifest)) continue; // optional platform packages not installed here
    const pkg = JSON.parse(readFileSync(manifest, 'utf8'));
    const name = pkg.name ?? key.replace(/^.*node_modules\//, '');
    checked += 1;
    const licence = npmLicense(pkg);
    if (!isPermissive(licence) && !isException(exceptions.npm, name)) {
        violations.push(`npm       ${name}@${pkg.version}  ${licence || '(no licence)'}`);
    }
}

// Composer: `composer licenses` lists dev packages as well.
const composerOutput = execFileSync('composer', ['licenses', '--format=json', '--no-interaction'], {
    cwd: root,
    encoding: 'utf8',
    stdio: ['ignore', 'pipe', 'ignore'],
});
const composer = JSON.parse(composerOutput);
for (const [name, info] of Object.entries(composer.dependencies ?? {})) {
    checked += 1;
    const licences = info.license ?? [];
    if (!isPermissiveList(licences) && !isException(exceptions.composer, name)) {
        violations.push(
            `composer  ${name}@${info.version}  ${licences.join(', ') || '(no licence)'}`,
        );
    }
}

console.log(`Checked ${checked} packages.`);
if (violations.length > 0) {
    console.error('Non-permissive licences found:');
    for (const line of violations) console.error(`  ${line}`);
    console.error(
        'Replace the dependency, or add a reviewed entry to scripts/ci/license-exceptions.json.',
    );
    process.exit(1);
}
console.log('All dependency licences are permissive.');
