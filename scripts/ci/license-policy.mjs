// Licence policy: only permissive licences are allowed for dependencies (CLAUDE.md, Stack section).

export const PERMISSIVE = new Set(
    [
        'MIT',
        'MIT-0',
        'ISC',
        'BSD-2-Clause',
        'BSD-3-Clause',
        '0BSD',
        'APACHE-2.0',
        'OFL-1.1',
        'CC0-1.0',
        'UNLICENSE',
        'BLUEOAK-1.0.0',
        'PYTHON-2.0',
        'CC-BY-4.0',
        'ZLIB',
    ].map((id) => id.toUpperCase()),
);

function tokenize(expression) {
    return expression.match(/\(|\)|[^\s()]+/g) ?? [];
}

/**
 * Evaluates an SPDX licence expression. `A OR B` is allowed when either side is allowed,
 * `A AND B` only when both are. `X WITH exception` is judged by X.
 * Anything that cannot be parsed is rejected.
 */
export function isPermissive(expression) {
    if (typeof expression !== 'string' || expression.trim() === '') {
        return false;
    }

    const tokens = tokenize(expression.trim());
    let position = 0;

    function parseOr() {
        let result = parseAnd();
        while (tokens[position]?.toUpperCase() === 'OR') {
            position += 1;
            const right = parseAnd();
            result = result || right;
        }
        return result;
    }

    function parseAnd() {
        let result = parseTerm();
        while (tokens[position]?.toUpperCase() === 'AND') {
            position += 1;
            const right = parseTerm();
            result = result && right;
        }
        return result;
    }

    function parseTerm() {
        const token = tokens[position];
        if (token === undefined) {
            return false;
        }
        if (token === '(') {
            position += 1;
            const inner = parseOr();
            if (tokens[position] === ')') {
                position += 1;
            }
            return inner;
        }
        position += 1;
        const allowed = PERMISSIVE.has(token.toUpperCase());
        if (tokens[position]?.toUpperCase() === 'WITH') {
            position += 2; // skip "WITH <exception>"
        }
        return allowed;
    }

    const result = parseOr();
    return position === tokens.length ? result : false;
}

/** Composer lists several licences as alternatives (any one may be chosen). */
export function isPermissiveList(licenses) {
    return Array.isArray(licenses) && licenses.some((licence) => isPermissive(licence));
}
