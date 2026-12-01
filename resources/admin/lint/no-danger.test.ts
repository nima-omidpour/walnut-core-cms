import { fileURLToPath } from 'node:url';
import { ESLint } from 'eslint';
import { describe, expect, it } from 'vitest';

const projectRoot = fileURLToPath(new URL('../../..', import.meta.url));

describe('react/no-danger', () => {
    it('reports dangerouslySetInnerHTML as an error', async () => {
        // ignore: false lints the fixture even though `npm run lint` skips it.
        const eslint = new ESLint({ cwd: projectRoot, ignore: false });
        const [result] = await eslint.lintFiles(['resources/admin/lint-fixtures/no-danger.tsx']);

        const ruleIds = result.messages.map((message) => message.ruleId);
        expect(ruleIds).toContain('react/no-danger');
        expect(result.errorCount).toBeGreaterThan(0);
        // Starting ESLint is slow when many test files run in parallel; the default 5 s is too tight.
    }, 30_000);
});
