# Chart

Stack: Laravel 12 + Blade + Tailwind CSS 3 + Alpine.js + three.js (PHP 8.2+)
Platforms: Web — responsive (desktop admin, mobile student/public). No native apps.
Visits: on

## Top tasks
1. Students: browse/search the catalog, request a loan (pick a length and pickup slot), read online — starts on `/student/dashboard` or `/catalog-3d`.
2. Librarians: manage circulation — dashboard alerts, issue loans, mark returns, verify reservations — starts on `/admin/dashboard`.
3. Librarians: manage books and students — catalog CRUD, categories, registration document review, users — starts on `/admin/dashboard` / `/admin/book`.

## Users and context
Librarians working at a desk (desktop, mouse/keyboard); students on phones (one-handed browser). Same app serves both roles.

## Brand
- Color: warm parchment/walnut/brass palette from `tailwind.config.js` — ink `#332A1F`, page ground `#F8F2E4` (`.bg-scholarly`), paper `#FAF3E2`, brass accent `#C67D20` / `#B06F1C`, walnut `#241D14` (sidebar and dark ground).
- Type: Instrument Sans (UI), Playfair Display (headings/serif), Dancing Script (script flourishes, brand marks, auth sheets); loaded from fonts.bunny.net.
- Keep: all of the brand look, in moderation — parchment/walnut/brass palette and serif type; cursive script on auth sheets and quotes; leather admin sidebar; 3D shelf hero and auth quill scene. Cursive on auth sheets wins over the generic-tell rule (it is the brand); readability refinements are welcome but ask first.
- Style: none

## Accepted
- `tracked-caps-label` in `.page-crumb`, `.section-label`, `.side-label`, `.dialog-kicker`, the admin sidebar brand/footer, and the `Keats' Library Collection` receipt/slip eyebrows: serif/tracked small-caps labels are part of the library brand typography kept for the Light checkout treatment (Brand rule).
- `glow-shadow` on `.parchment-sheet` and `.parchment-dialog` (`resources/css/app.css:462,592`): the warm paper shadow is the intentional brand surface for auth and confirm sheets.
- `icon-tile` on the admin sidebar brand mark (`resources/views/admin/layouts/sidebar.blade.php:14`) and student nav logo (`resources/views/layouts/navigation.blade.php:13`): brand logo marks, not generic feature tiles.
- `status-dot` at `resources/css/app.css:793`: the detector matched the native radio indicator in `.pref-option`, not a decorative status dot.

## Off limits
- 3D catalog (`/catalog-3d`) and online reader (`/read/{book}`): do not restructure or change their controls/flows.
