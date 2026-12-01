import { defineConfig } from 'vitest/config';
import { fileURLToPath } from 'node:url';

export default defineConfig({
    root: fileURLToPath(new URL('.', import.meta.url)),
    test: {
        include: ['resources/admin/**/*.test.{ts,tsx}', 'scripts/**/*.test.mjs'],
        // Browser APIs jsdom lacks (matchMedia, pointer capture); a no-op in node-only tests.
        setupFiles: ['resources/admin/src/test/setup.ts'],
    },
});
