import js from '@eslint/js';
import globals from 'globals';
import tseslint from 'typescript-eslint';
import react from 'eslint-plugin-react';
import reactHooks from 'eslint-plugin-react-hooks';
import prettier from 'eslint-config-prettier';

export default tseslint.config(
    {
        // lint-fixtures holds code that breaks rules on purpose; the lint test checks it directly.
        ignores: [
            'vendor/**',
            '.claude/**',
            'extensions/**',
            'node_modules/**',
            'public/**',
            'storage/**',
            'bootstrap/cache/**',
            'resources/admin/lint-fixtures/**',
            'resources/admin/src/types/generated.ts',
        ],
    },
    js.configs.recommended,
    ...tseslint.configs.recommended,
    {
        files: ['**/*.{js,mjs,jsx,ts,tsx}'],
        plugins: {
            react,
            'react-hooks': reactHooks,
        },
        languageOptions: {
            globals: { ...globals.browser, ...globals.node },
            parserOptions: {
                ecmaFeatures: { jsx: true },
            },
        },
        settings: {
            // React 19 is the admin's runtime; pin it so lint does not need react installed yet.
            react: { version: '19.0' },
        },
        rules: {
            ...react.configs.recommended.rules,
            ...react.configs['jsx-runtime'].rules,
            ...reactHooks.configs.recommended.rules,
            // Types ensure props are checked, so prop-types are not needed.
            'react/prop-types': 'off',
            // Never render user content with dangerouslySetInnerHTML (see CLAUDE.md, rule 10).
            'react/no-danger': 'error',
        },
    },
    prettier,
);
