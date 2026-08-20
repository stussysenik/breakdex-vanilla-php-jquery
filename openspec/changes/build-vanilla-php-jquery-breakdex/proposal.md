# Build Vanilla PHP + jQuery Breakdex

## Why

Breakdex currently exists as a Flutter mobile app and a Next.js web mirror. Both are
heavy: Flutter needs a full SDK + Xcode + CocoaPods (990s release builds), and the web
mirror is Next.js 15 + Firebase Auth + UnoCSS. Neither is the simplest thing that ships.

This change builds Breakdex as a **zero-build-step, deploy-anywhere web app** using the
levelsio philosophy: PHP + jQuery + SQLite + plain CSS. One codebase reaches web, Android
(home-screen PWA), and iOS (home-screen PWA). No TypeScript compiler, no bundler, no
framework churn. Edit a file, refresh the browser, done.

The Flutter app is the feature spec — every capability listed below maps to an existing
`lib/features/*` surface. This change does not invent features; it ports them to a stack
that one person can build, deploy to a $5 VPS, and iterate on in public.

## What Changes

- **Backend**: Vanilla PHP with a single `index.php` front controller. SQLite database
  (file-based, zero server). REST-ish endpoints for CRUD. Optional JSDoc-style type
  annotations in comments (no build step). No framework — raw `$_GET`/`$_POST`,
  `json_encode()`, `PDO` with `SQLITE3`.

- **Frontend**: Vanilla JavaScript with jQuery (CDN, zero install). No bundler, no
  transpiler, no npm. `$.get()`/`$.post()` for API calls. Imperative DOM manipulation
  organized into screen modules. Plain CSS with custom properties for design tokens.

- **Database**: SQLite with a schema mirroring the Flutter app's Drift tables
  (moves, combos, sets, move_combos, review_log, categories, sync_state). Migrations are
  SQL files run on startup if a `schema_version` table lags.

- **Mobile**: PWA via `manifest.webmanifest` + service worker (`sw.js`). Installable to
  home screen on Android and iOS. Offline cache of app shell. No app store, no review
  process, instant updates.

- **Video handling**: HTML5 `<video>` for playback. File input for import. Thumbnails via
  `canvas` frame-grab. No ffmpeg, no transcoding — original bytes preserved (invariant,
  matches Flutter app's "original bytes are truth" ruling).

- **Review (FSRS 2.0)**: Spaced-repetition scheduler implemented in vanilla JS. Four grades
  (Again, Hard, Good, Easy). Same algorithm as Flutter `fsrs` package, ported to JS.

- **Flow graph**: SVG-based move-to-move transition graph. Vanilla JS for layout and
  interaction. No D3, no graph library — hand-rolled for simplicity.

- **Sync (optional, later phase)**: Appwrite client called directly from JS (Appwrite has
  a JS SDK). Local-first: all data lives in SQLite; sync is additive. When sync is off,
  the app works 100% offline.

- **Design system**: CSS custom properties for tokens (colors, spacing, radius, type).
  Matches Flutter's Face Law doctrine: one frame, monochrome carries, color marks state.
  No utility framework — hand-written semantic classes.

## Capabilities

### New

- `vanilla-backend`: Single-entry-point PHP API with SQLite. CRUD for moves, combos,
  sets, categories. Auth (Google OAuth via Appwrite). Sync endpoints.

- `vanilla-frontend`: jQuery-based SPA. Hash-based routing (#/arsenal, #/review, #/flow).
  Screen modules with imperative DOM rendering. API client wrapper.

- `arsenal-screen`: Browse moves by list or gallery. Search, filter by category.
  Video-first creation: pick or record (camera input), name, save. Move detail with
  video playback, metadata, annotations.

- `review-screen`: FSRS 2.0 sessions. Four grades. Deck-based and state-based modes.
  Session completion screen. Review log stored locally.

- `flow-screen`: Move-to-move transition graph (SVG). Single-move focus mode. Multi-select
  set creation. Inspector for connection counts.

- `stats-screen`: Card counts by learning state. Response quality distribution. Timeline
  history. Retention curves. Calendar heat-map.

- `lab-screen`: Project-based organization. Sets, milestones, daily practice quicklog.
  Aura system for momentum/consistency.

- `battle-screen`: Head-to-head move/combo comparison.

- `settings-screen`: Theme (light/dark), categories, sync toggle, data export.

- `pwa-shell`: Service worker for offline app shell. manifest.webmanifest for install.
  Icon set. Cache-first for assets, network-first for API.

- `local-storage`: SQLite via PDO. Schema versioning. Import/export as JSON.

## Footprint estimate

| Surface | Delta |
| --- |
| `index.php` (front controller, routing, auth) | +200 |
| `api/moves.php`, `api/combos.php`, `api/sets.php`, `api/review.php`, `api/sync.php` | +600 |
| `lib/db.php` (SQLite connection, migrations) | +100 |
| `lib/fsrs.php` (FSRS 2.0 scheduler) | +150 |
| `lib/auth.php` (Google OAuth) | +80 |
| `public/index.html` (SPA shell) | +80 |
| `public/js/app.js` (router, API client) | +200 |
| `public/js/screens/arsenal.js` | +300 |
| `public/js/screens/review.js` | +250 |
| `public/js/screens/flow.js` | +350 |
| `public/js/screens/stats.js` | +200 |
| `public/js/screens/lab.js` | +200 |
| `public/js/screens/battle.js` | +150 |
| `public/js/screens/settings.js` | +150 |
| `public/js/fsrs.js` (FSRS 2.0 in JS) | +120 |
| `public/css/style.css` (design tokens + screens) | +400 |
| `public/sw.js` (service worker) | +60 |
| `public/manifest.webmanifest` | +20 |
| `public/icons/` (PWA icons, generated) | +5 |
| `schema/` (SQLite migrations) | +150 |
| Tests (`tests/`,PHPUnit or simple assert scripts) | +300 |

Net: ~~3,900 product LOC across ~25 files. Zero dependencies on the backend. Frontend
loads jQuery from CDN (or ~30KB local fallback).

## Non-goals

- **No build step** — ever. This is invariant. If the app outgrows no-build-step, that's a
  future migration decision, not a feature.
- **No framework** — no React, no Vue, no Svelte, no Laravel, no Symfony. Vanilla PHP +
  vanilla JS + jQuery only.
- **No npm** — no package.json, no node_modules. jQuery loads from CDN with a local
  fallback. No bundler, no linter, no formatter (use your editor).
- **No TypeScript** — types are communicated through JSDoc comments and clear naming. If
  you need more, that's a sign to migrate (see above).
- **No realtime collaboration** — single-user private space, matching Flutter's ruling.
- **No transcoding** — video bytes are preserved as-is. Original file is never modified.
- **No native app** — PWA only. If you need App Store presence later, wrap in Capacitor
  (future change).
