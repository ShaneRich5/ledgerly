---
paths:
  - 'resources/js/**/*.tsx'
---

# Js

## Name React component files in kebab-case
All React component/page/layout/hook files under resources/js must use kebab-case filenames (e.g. `app-sidebar.tsx`, `two-factor-setup-modal.tsx`, `use-mobile.tsx`), never PascalCase or camelCase. This applies to components, pages, layouts, and hooks. It does not apply to `resources/js/actions/**`, `resources/js/routes/**`, or `resources/js/wayfinder/**`, which are Wayfinder-generated and mirror PHP namespace casing.
