# Persistent reader error — closed dialog regression

## Root cause

The reader's native loading and error `<dialog>` elements were hidden by JavaScript state but remained visually visible because `resources/css/reader.css` gave `.reader-overlay` `display: grid`.

That author rule overrides the HTML dialog UA rule for `dialog:not([open])`, which normally sets closed dialogs to `display: none`. As a result:

- both closed dialogs could occupy the top layer/layout
- the closed error dialog remained visible after successful initialization
- it intercepted clicks on Next, Previous, text, and keyboard controls
- the issue appeared for both admin and student users because it was browser/CSS behavior

## Fix

Added an explicit native-dialog closed state before the general overlay rule:

- `dialog.reader-overlay:not([open]) { display: none; }`

## Browser reproduction

Tested with real headless Chromium against `/read/2` as an authenticated admin:

- initial loading dialog: `display:none`, `open:false`
- initial error dialog: `display:none`, `open:false`
- reader loaded: Chapter 1/61, Page 1/9
- Next button clicked: Page 2/9
- text flow translated successfully
- no error dialog opened

## Verification

- CSS rebuilt successfully
- Next-page behavior reproduced and passed in Chromium
- `ModernWebAccessibilityTest` and `EbookReaderTest`: 15 passed, 408 assertions
- Pint: passed

## Scope

No route, controller, catalog, or business logic changes were made.
