// Deliberately violates react/no-danger. The lint test in resources/admin/lint/ asserts that ESLint reports it.
// This file is excluded from `npm run lint` in eslint.config.js.
export function UnsafeHtml({ html }: { html: string }) {
    return <div dangerouslySetInnerHTML={{ __html: html }} />;
}
