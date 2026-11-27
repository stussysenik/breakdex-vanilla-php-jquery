# Breakdex Vanilla PHP + jQuery

A breakdance move database that installs on shared hosting with no build step.

**Reviewed 2026-11-27** · 2026-08-20 → 2026-08-20 · 1 commit

- **What it is** — PHP 8 with PDO/SQLite, a jQuery SPA and an installable PWA
- **Focus** — keeping practice data portable when there is no npm, Composer or CI
- **Learning outcome** — drop the folder on a cheap VPS and review moves offline
- **Innovation** — FSRS 2.0 runs in both `lib/fsrs.php` and `public/js/fsrs.js`, so grading works with or without a round trip
- **Build** — one-day build, 1 commit

## Screenshots / evidence

No captured visual surface — two PWA icon files ship; no rendered page was captured

## Run

```bash
php -S localhost:8080 -t public public/router.php
php tests/run.php
```

## Details

- "Face Law" governs the chrome: one frame, one primary action per band, density from tokens only
