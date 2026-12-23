Dr. Unslopovich's diagnosis
Verdict: The books were still installed and readable; the native reader-loading overlay change exposed a dialog-state race and generic fetch errors.
Stack: Laravel 12 + Blade + vanilla JS ebook reader
Reviewed: `/read/{book}`, specifically Pride and Prejudice and the reader manifest/chapter requests.

Root cause
- The Pride and Prejudice manifest and chapter files were present and reachable. HTTP checks returned 200 for `manifest.json` and `chapter-01.txt`.
- The previous native-dialog treatment called `setLoading(false)`, which delayed closing the loading dialog, while `showError()` opened the error dialog immediately. On success, the loading dialog could also remain stale in the native top layer.
- This was an implementation regression in `resources/js/reader.js`, not a change in book availability or physical/ebook permissions.

Fix
- Loading and error dialogs now share a deterministic state: loading opens at start, closes immediately on success or failure, and only the error dialog opens after loading closes.
- Manifest and chapter fetches now use `no-store` and report network or HTTP status-specific recovery messages.
- Retry closes the error dialog before reopening the book.

Verification
- Manifest: HTTP 200.
- First chapter: HTTP 200.
- JS syntax: passed.
- `EbookReaderTest` and `ModernWebAccessibilityTest`: 15 passed, 406 assertions.
- Full suite: 122 passed, 1074 assertions.
- Pint and `npm run build`: passed.
- Wiring check: 7/7 links, 43/43 IDs, 5/5 files retained.

Not checked
- Live browser confirmation with screenshots remains unavailable because no Chromium/Playwright runtime is installed.
