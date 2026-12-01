import { describe, expect, it } from 'vitest';
import { isPermissive, isPermissiveList } from './license-policy.mjs';

describe('licence policy', () => {
    it.each(['MIT', 'ISC', 'BSD-3-Clause', 'Apache-2.0', 'OFL-1.1', '(MIT OR Apache-2.0)'])(
        'allows %s',
        (licence) => {
            expect(isPermissive(licence)).toBe(true);
        },
    );

    it.each(['GPL-3.0-only', 'AGPL-3.0', 'LGPL-2.1', 'MPL-2.0', 'SSPL-1.0', 'UNLICENSED', ''])(
        'rejects copyleft or unknown licence "%s"',
        (licence) => {
            expect(isPermissive(licence)).toBe(false);
        },
    );

    it('accepts an OR expression when one side is permissive', () => {
        expect(isPermissive('(GPL-3.0-only OR MIT)')).toBe(true);
    });

    it('rejects an AND expression when one side is copyleft', () => {
        expect(isPermissive('MIT AND GPL-3.0-only')).toBe(false);
    });

    it('rejects an expression it cannot parse', () => {
        expect(isPermissive('MIT )(')).toBe(false);
    });

    it('treats a Composer licence list as alternatives', () => {
        expect(isPermissiveList(['GPL-2.0-or-later', 'MIT'])).toBe(true);
        expect(isPermissiveList(['GPL-3.0-only'])).toBe(false);
    });
});
