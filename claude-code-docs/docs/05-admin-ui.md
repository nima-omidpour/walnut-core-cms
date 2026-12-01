# 05 React admin panel

The admin is a TypeScript React SPA, right-to-left by default, organised by feature module, with server data managed only through TanStack Query. Start from the shadcn-admin template (https://github.com/satnaing/shadcn-admin, MIT). Demo: https://shadcn-admin.netlify.app/

## Frontend structure
```
resources/admin/src/
  app/            # router, providers (Query, i18n, Direction, Theme), layout, auth guard
  lib/api/        # axios client (XSRF, 401/419 handling), query keys, error mapping
  types/generated.ts   # generated from PHP Data classes, never edited by hand
  components/     # design system: shadcn/ui wrappers, DataTable, FormField, MediaPicker, JalaliDatePicker, SlugInput, SeoPanel
  modules/
    content/      # list, editor, revisions
    media/        # library, uploader, cropper
    navigation/   # menu builder
    forms/ users/ seo/ settings/ appearance/ system/
  locales/fa/ locales/en/
```

## UX direction
1. **Calm and content-first:** neutral palette, one accent colour, Vazirmatn font, plenty of white space. Editors spend hours here.
2. **Collapsible sidebar** grouped by job (Content, Media, Appearance, Users, Settings), plus a Ctrl+K command search to jump anywhere.
3. **The same layout on every list screen:** filters on top, table, bulk actions, status tabs (Published, Draft, Scheduled).
4. **Distraction-free editor:** content in the centre; status, publish date, slug, terms, featured image and SEO in a side panel; autosave every 30 seconds with a clear "Saved" indicator.
5. **Action-focused dashboard:** recent drafts, scheduled posts, 404s to fix, site health warnings. No vanity charts.
6. **RTL and Jalali dates everywhere**, dark mode, full keyboard use.

## Standards
- One pattern per screen type. List screens use the shared `DataTable` (server-side filter, sort, paginate, bulk actions, filters in the URL). Edit screens use React Hook Form + Zod with server errors mapped back to fields.
- Editor screen: block editor in the centre, SEO panel with Google preview, unsaved-changes guard, preview in a new tab.
- RTL and Persian: `dir="rtl"` on `<html>` for Persian; Tailwind logical utilities only (`ms-`, `pe-`, `start-`), no `left`/`right`; Vazirmatn self-hosted; numbers displayed with Persian digits but inputs accept both.
- Permissions: a `<Can permission="content.publish">` component and route guards driven by `/me`.
- Performance: route-level code splitting; the editor bundle loads only on edit screens; initial JS under about 250 KB gzipped, enforced in CI.
- Accessibility: keyboard-usable menus and dialogs (Radix), visible focus, labels on every input; WCAG 2.1 AA target.
- Extensibility: modules register routes, sidebar items, dashboard widgets and editor blocks through a small registry (`registerAdminModule({...})`).
- No foreign runtime calls: no Google Fonts, CDNs or analytics in the admin bundle.
