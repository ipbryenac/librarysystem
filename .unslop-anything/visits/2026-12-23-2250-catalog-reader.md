Dr. Unslopovich's diagnosis
Verdict: The fallback catalog and ebook reader are meaningful, but the 3D-only book selection has keyboard and screen-reader gaps, and the reader removes focus indicators on several controls.
Stack: Laravel 12 + Blade + Tailwind CSS 3 + Alpine.js + three.js (web app with source)
Reviewed: `/catalog-3d` and `/read/{book}`; 3D catalog browsing/detail/borrow entry and online reader navigation. Reviewed from source and route/feature tests; live screenshots were not available because no local browser runtime/Playwright/Chromium was installed.
Score: 15/24 Admitted  Task path 3 · Truth 4 · Native fit ~2 · States and input ~3 · Access ~2 · Specificity 4
Performance: Not profiled. Static leads: the 3D catalog imports Three.js and builds up to 600 embedded book meshes; the reader ships a 545 KB WebGL chunk only to catalog/3D routes, and paginated text is remeasured on resize/font changes.

Critical
- `resources/views/library3d/catalog.blade.php:23` `/catalog-3d` exposes its primary book-selection surface as a canvas with pointer/raycast interactions only (`resources/js/3d/catalog.js:635-660`). The server-rendered fallback table exists, but it is hidden once Three.js starts (`resources/js/3d/catalog.js:768-772`) and no equivalent keyboard-operable book rows remain in the 3D state. Keyboard users and screen-reader users cannot discover or select individual books through the 3D canvas. -> Provide a keyboard-operable book index or keep the fallback table reachable after scene boot, with real links/buttons to open detail/read/borrow actions.
- `resources/css/reader.css:275,304` the reader viewport and generated book-flow deliberately remove `outline: none` with no replacement, while `resources/js/reader.js:104` programmatically focuses `viewport` after opening. A visible focus target is absent at the main reading surface. -> Add a visible `:focus-visible` outline on `.book-viewport` and retain a high-contrast focus indicator on the text flow surface.

Noticeable
- `resources/css/reader.css:101-105,182-185,471-475,666-670,726-729` the back link, text-size controls, page buttons, colophon summary, and source link set `outline: none` after or instead of a replacement focus style; the detector also found the font-control, viewport, flow, and page-button variants. -> Replace these removals with explicit `outline: 2px solid ...; outline-offset: 2px` focus-visible styles from the brass palette.
- `resources/views/library3d/catalog.blade.php:97-100` catalog search uses a placeholder as its only label (`catalog-search`). -> Add a visible or screen-reader label such as `aria-label="Search the catalog"` and persist it as a text label beside or above the control.
- `resources/js/3d/catalog.js:545-622` opening a detail side panel changes text and control visibility but does not move focus into the panel or restore focus to the selected canvas/book on close. -> Move focus to the panel heading or close control on open and restore focus to a stable catalog control on close.
- `resources/js/reader.js:492-510` Escape navigates back to the catalog globally; Arrow/Page and PageDown/PageUp work only while focus is outside controls. The book surface has `tabindex=-1`, not a normal sequential stop, and keyboard users can reach text only after programmatic focus. -> Keep the reading navigation but add clear, visible controls and expose page turn semantics in a keyboard-readable status/instructions region.
- `resources/views/reader/show.blade.php:124-135` reader load failures use a full-screen error overlay with retry/back actions, which is good, but its cards and controls are not native dialog elements and the loading overlay can be bypassed by tabbing behind it. -> Use a native modal `<dialog>` for blocking errors/loading, or make the background inert; preserve the existing recovery copy and actions.
- `resources/views/reader/show.blade.php:68-77,86-93` page controls, the candle, and candle hint are compact: phone page buttons are 36px and font controls are 30px at the small breakpoint (`resources/css/reader.css:894-913,916-943`), below the 44px touch target floor. -> Raise the touch targets to at least 44px, especially the font controls and page/candle controls, while preserving the compact visual geometry.

Minor
- `resources/views/library3d/catalog.blade.php:185-188` desktop/mobile hints use middle-dot-separated instructions. -> Put each mouse/touch instruction on a separate line or in a compact labelled control row.
- `resources/views/reader/show.blade.php:97-101` provenance summary copy uses an em dash and a short text label. -> Change `title="Text: public domain — source and license"` to sentence copy such as `title="Text: public domain. Source and license"`.
- `resources/css/reader.css:683` the colophon uses a colored dot beside a credit label. The chart accepts status dots only as real status; this dot appears decorative. -> Remove the dot or pair it with a visible status/meaning label, not color alone.
- `resources/views/library3d/catalog.blade.php:220-267` the fallback table has no named region/caption and the headers are tracked-caps. -> Add a caption or labelled region and sentence-case headers if fallback table redesign is later reviewed.

Ask first
- `resources/js/3d/catalog.js:545-622, resources/views/library3d/catalog.blade.php:105-176` moving focus, restoring focus, or converting the side panel to a native dialog would change the detail-panel interaction and close behavior. -> Proposed fix: treat the detail surface as a labelled native or accessible non-modal side panel with `Esc`/close and focus return; this is navigation/focus behavior, not a visual-only refinement.
- `resources/views/library3d/catalog.blade.php:205-267` keeping or exposing the fallback table after Three.js starts would change what the 3D catalog surface shows and adds an extra user-visible catalog mode. -> Proposed fix: add a stable keyboard/assistive-tech index view without changing the 3D scene or route.

Waived
- `tracked-caps-label` on the catalog's `ISBN`, `Category`, `Copies`, table headers and reader chapter kicker/progress copy: part of the established scholarly/library brand, and not a task-blocking generic eyebrow in this context.
- `glow-shadow` on the reader paper and candle: intentional room/print/candle atmosphere, consistent with the accepted warm material surface from the chart.
- `glass-everywhere` on the catalog HUD and reader status: limited top-layer controls over a dynamic 3D/book surface, not a card-heavy generated layout.
- `icon-tile` and shelf arrows: compact controls tied to real icon actions, not decorative feature-card tiles.

Worth keeping
- The catalog already has a server-rendered, always-readable list when WebGL is unavailable.
- The reader has real loading, error, retry, chapter, text-size, page, candle, and colophon states; chapter text is cached/prefetched and reading position is persisted.
- Catalog and reader routes remain authenticated and enforce role-aware access through the existing middleware/controller behavior.
- The 3D catalog encodes availability, pending holds, and ebook access with text as well as 3D visual state.
- The reader's phone layout switches to one visible page and the 3D catalog has a separate mobile shelf pan/fallback experience.
- The book pack remains public-domain or manifest-backed, and source/license information is linked in the colophon.

Not checked
- Live screenshot verification at 375, 768, 1280, and 1920 widths, 200% zoom, light/dark, and reduced motion: no Chromium/Playwright/Puppeteer runtime was installed.
- DOM probe, contrast sampling, pixel clipping, real target-size sampling, and keyboard/screen-reader interaction: not run.
- Performance not profiled. Static leads only: 600 embedded 3D books, WebGL 3D bundle, and reader re-pagination.
- The 3D reader and catalog JS behavior was not exercised in a browser; route/auth behavior and feature suites were exercised from Laravel tests.
- The `/catalog-3d` and `/read/{book}` files, flows, controls, and routes were not edited.

Feature verification
- `php artisan test tests/Feature/ThreeDCatalogTest.php tests/Feature/EbookReaderTest.php`: 20 passed, 408 assertions.
- Route list confirmed `/catalog-3d` and `/read/{book}` remain mapped and unchanged.
- Detector: 5 scoped files scanned, 28 findings; triaged: real accessibility leads and a few copy/layout labels, with accepted brand waivers and no false web floor claim.
