Dr. Unslopovich's diagnosis
Verdict: The reader font controls were present but visually too abstract; they now use visible A− / A+ labels and 44 px targets.
Stack: Laravel 12 + Blade + vanilla reader JavaScript + reader CSS (web app with source)
Reviewed: `/read/{book}`, specifically Dracula, before and after the toolbar treatment; desktop Chromium screenshot and live click behavior.
Score: 21/24 Discharged  Task path 4 · Truth 4 · Native fit 4 · States and input 4 · Access ~4 · Specificity 5, capped at 24
Performance: Not profiled with Lighthouse or Chrome Performance. Live font resizing re-paginated without exceptions or overflow.

After a treatment
Changed by screen
- `resources/views/reader/show.blade.php:41-44`: changed the two bare text-size symbols to visibly labeled `A−` and `A+` buttons. Kept the existing accessible names, native titles, and 44 px target behavior.
- `resources/css/reader.css:171-182`: expanded desktop font buttons from 34×34 px to at least 44×44 px and made the label typography readable.
- `tests/Feature/ModernWebAccessibilityTest.php`: added permanent assertions for visible and accessible font controls and their re-pagination hooks.

Verified
- Dracula header live: Chapter select and both font controls are visible in the top-right.
- The smaller control is 44×44 px and reads `A−` visually; accessible name is “Smaller text.”
- The larger control is 44×44 px and reads `A+` visually; accessible name is “Larger text.”
- Clicking Larger changed Dracula Chapter 1 from 36 spreads to 40 spreads.
- Clicking Smaller returned the spread count to 36.
- No error dialog opened and no document-level horizontal overflow appeared.
- Wiring check: 2/2 links, 18/18 IDs, 3/3 files retained.
- Reader detector: 8 visual atmosphere hits only; no control-blocking finding.
- `ModernWebAccessibilityTest` and `EbookReaderTest`: 15 passed, 417 assertions.
- `npm run build`: passed.
- Pint: passed.

Worth keeping
- Chapter selector remains intact in its existing position.
- Visible font labels remain compact and recognizable without moving the toolbar.
- Phone 44 px target behavior remains unchanged.
- The reader text still re-paginates after every font and resize change.

Not checked
- Live screen-reader spoken names were not checked on a running Orca/VoiceOver/NVDA session.
- Real OS browser zoom and Forced Colors mode were not checked live.
- Performance timing was not profiled.

Modern Web Guidance
Modern Web Guidance shaped the 44 px minimum target, visible icon labels, native titles, and accessible button names.

Rewritten
- `resources/views/reader/show.blade.php:42` bare `−` -> visible `A−` with “Smaller text” accessible name and title (discoverability)
- `resources/views/reader/show.blade.php:43` bare `+` -> visible `A+` with “Larger text” accessible name and title (discoverability)
