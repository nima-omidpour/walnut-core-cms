import { defineConfig } from 'vitest/config';
import { fileURLToPath } from 'node:url';

export default defineConfig({
    root: fileURLToPath(new URL('.', import.meta.url)),
    test: {
        include: ['resources/admin/**/*.test.{ts,tsx}', 'scripts/**/*.test.mjs'],
        // Browser APIs jsdom lacks (matchMedia, pointer capture); a no-op in node-only tests.
        setupFiles: ['resources/admin/src/test/setup.ts'],
        // Screen tests render whole lazy-loaded pages in jsdom; with many workers running in
        // parallel the first load of a page can pass the 5 s default.
        testTimeout: 15_000,
    },
});
