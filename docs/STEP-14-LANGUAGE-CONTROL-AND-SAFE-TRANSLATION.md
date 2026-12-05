# STEP 14 — Circular language control and safer interface translation

## Changes
- The language selector is now a compact 42px circular globe control (40px on small screens). The native select remains keyboard/screen-reader accessible and opens the FR/AR/EN choices.
- The browser translator now translates only complete strings present in the maintained interface dictionary. It no longer replaces fragments inside arbitrary text nodes.
- This prevents free-text database content (names, room descriptions, notes, inventory designations, user-entered labels) from being rewritten by substring matching.
- Elements can explicitly opt out with `data-no-translate` or `translate="no"`.
- Added support for translating `alt` attributes and document titles when an exact dictionary entry exists.
- Bumped language asset versions to v6 to avoid stale browser cache.

## Important limitation
A string that is not yet present in the translation dictionary remains in its source language. Add a complete French interface phrase and its Arabic/English equivalents to `web/assets/js/language-switcher.js` (object `D`) to translate it. Do not add user-authored database content to this dictionary.

## Validation
- PHP syntax: all 41 PHP files checked successfully.
- JavaScript syntax: `node --check web/assets/js/language-switcher.js` passed.
- No database schema, data, or SQL seed files were changed or executed.
- Browser visual/functional testing still needs to be performed in the user's XAMPP environment.
