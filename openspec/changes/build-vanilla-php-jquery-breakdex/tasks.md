# Tasks — Vanilla PHP + jQuery Breakdex

## Phase dependencies

Phases 1–2 independent (can run in parallel). Phase 3 consumes Phase 1+2.
Phase 4–9 each consume Phase 3. Phase 10 (PWA) is independent but ships last.

---

## Phase 1: Backend Core (PHP + SQLite) [independent]

- [ ] **1.1** `index.php` front controller with route dispatch (`$_GET['route']`)
- [ ] **1.2** `lib/db.php` — PDO + SQLite connection, `schema_version` check, migration runner
- [ ] **1.3** `schema/001_initial.sql` — all tables (moves, combos, sets, move_combos, set_members, review_log, fsrs_state, categories, sync_state)
- [ ] **1.4** `schema/002_seed.sql` — default categories (Power, Footwork, Freezes, Toprock, Flips)
- [ ] **1.5** `api/moves.php` — full CRUD (list, get, create, update, delete)
- [ ] **1.6** `api/combos.php` — full CRUD with move ordering
- [ ] **1.7** `api/sets.php` — full CRUD with combo membership
- [ ] **1.8** `api/categories.php` — list, create, update sort order
- [ ] **1.9** `api/review.php` — submit grade, get due moves, get session state
- [ ] **1.10** `lib/fsrs.php` — FSRS 2.0 scheduler (PHP side, for sync/backup)
- [ ] **1.11** Consistent JSON envelope (`{ok, data, error}`) across all endpoints
- [ ] **1.12** `public/.htaccess` — clean URL rewrite to `index.php?route=`

## Phase 2: Frontend Shell (jQuery SPA) [independent]

- [ ] **2.1** `public/index.html` — SPA shell with `#content` mount point
- [ ] **2.2** `public/js/app.js` — hash router (`#/arsenal`, `#/review/{id}`, etc.)
- [ ] **2.3** `public/js/api.js` — `$.getJSON`/`$.post` wrapper with error handling
- [ ] **2.4** `public/js/screens.js` — screen registry + mount/unmount lifecycle
- [ ] **2.5** `public/css/style.css` — design tokens (custom properties), reset, base
- [ ] **2.6** `public/css/frame.css` — stacked-papers layout (header/content/nav bands)
- [ ] **2.7** `public/css/nav.css` — bottom nav bar with 5 icons
- [ ] **2.8** `public/css/components.css` — move card, video thumbnail, buttons, inputs
- [ ] **2.9** jQuery loaded from CDN with local fallback (`vendor/jquery-3.7.1.min.js`)
- [ ] **2.10** Mobile viewport meta + touch-friendly tap targets (min 44px)

## Phase 3: Arsenal Screen [consumes 1+2]

- [ ] **3.1** `public/js/screens/arsenal.js` — move grid/list with category filter
- [ ] **3.2** Move card component: thumbnail (video poster), name, category badge, due indicator
- [ ] **3.3** Search input (debounced 300ms, queries `api/moves.php?search=`)
- [ ] [ ] **3.4** Category filter chips (horizontal scroll, highlights active)
- [ ] **3.5** Add move flow: file input (accept video/*, capture=camera on mobile)
- [ ] **3.6** Video upload: `FormData` + `$.ajax` with progress bar
- [ ] **3.7** Move detail view: HTML5 video player, metadata, notes, edit/delete
- [ ] **3.8** Thumbnail generation: canvas frame-grab at 1s, stored as data-URL in DB
- [ ] **3.9** Empty state: "No moves yet — tap + to add your first move"
- [ ] **3.10** Infinite scroll or pagination (load 50, scroll loads more)

## Phase 4: Review Screen [consumes 3]

- [ ] **4.1** `public/js/screens/review.js` — session manager
- [ ] **4.2** `public/js/fsrs.js` — FSRS 2.0 algorithm (vanilla JS port)
- [ ] **4.3** Pre-screen: deck selector + "Start Session" CTA
- [ ] **4.4** Review screen: full-bleed video, question prompt, grade buttons
- [ ] **4.5** Four grade buttons: Again (red), Hard (orange), Good (green), Easy (blue)
- [ ] **4.6** Show answer: reveals move name + interval after grading
- [ ] **4.7** Session completion: stats (reviewed count, accuracy, time)
- [ ] **4.8** Review log stored locally in `review_log` table
- [ ] **4.9** Due count badge on nav icon
- [ ] **4.10** Keyboard shortcuts: 1=Again, 2=Hard, 3=Good, 4=Easy, Space=show answer

## Phase 5: Flow Screen [consumes 3]

- [ ] **5.1** `public/js/screens/flow.js` — SVG graph renderer
- [ ] **5.2** Fetch moves + transitions from `api/moves.php?include_transitions=1`
- [ ] **5.3** SVG node rendering: circle per move, lines for transitions
- [ ] **5.4** Click node → focus mode: shows connected moves, connection count
- [ ] **5.5** Pinch-zoom / drag-pan on SVG (touch + mouse)
- [ ] **5.6** Category color-coding of nodes (optional, monochrome default)
- [ ] **5.7** Multi-select: tap multiple nodes → "Create Set" action
- [ ] **5.8** Empty state: "Add moves and connect them to see your flow"

## Phase 6: Stats Screen [consumes 3+4]

- [ ] **6.1** `public/js/screens/stats.js`
- [ ] **6.2** Card count by state (new/learning/review) — bar chart in CSS
- [ ] **6.3** Response quality distribution (grade pie/bar)
- [ ] **6.4** Timeline: reviews per day (last 30 days) — CSS bar chart
- [ ] **6.5** Retention curve: % correct over time
- [ ] **6.6** Calendar heat-map (last 90 days, GitHub-style)
- [ ] **6.7** Aggregate numbers: total moves, total reviews, streak count

## Phase 7: Lab Screen [consumes 3]

- [ ] **7.1** `public/js/screens/lab.js`
- [ ] **7.2** Project list with progress bars
- [ ] **7.3** Quicklog: "Practiced today" one-tap button
- [ ] **7.4** Streak counter (consecutive days with review)
- [ ] **7.5** Aura visualization: color/intensity based on consistency
- [ ] **7.6** Milestone tracking (e.g., "10 reviews", "5 moves learned")

## Phase 8: Battle Screen [consumes 3]

- [ ] **8.1** `public/js/screens/battle.js`
- [ ] **8.2** Side-by-side video comparison (two moves)
- [ ] **8.3** Random matchup or category-filtered matchup
- [ ] **8.4** "Winner" tap → stores result, loads next matchup
- [ ] **8.5** Head-to-head record display

## Phase 9: Settings Screen [consumes 1+2]

- [ ] **9.1** `public/js/screens/settings.js`
- [ ] **9.2** Theme toggle (light/dark, persists in `localStorage`)
- [ ] **9.3** Category management (add/edit/reorder)
- [ ] **9.4** Sync toggle (enable/disable Appwrite sync)
- [ ] **9.5** Export data: download SQLite file + JSON backup
- [ ] **9.6** Import data: file upload to restore
- [ ] **9.7** Clear all data (with confirmation)
- [ ] **9.8** About: version, license, link to source

## Phase 10: PWA Shell [independent, ships last]

- [ ] **10.1** `public/manifest.webmanifest` — name, icons, theme color, display: standalone
- [ ] **10.2** `public/sw.js` — service worker with cache-first for app shell, network-first for API
- [ ] **10.3** PWA icons: 192x192, 512x512 (generate from SVG source)
- [ ] **10.4** Install prompt: custom banner "Add to Home Screen"
- [ ] **10.5** Offline fallback: cached shell works without network
- [ ] **10.6** Cache versioning: bump on deploy, auto-update

---

## Done criteria

- All phases complete
- `php -S localhost:8080` serves the full app
- Arsenal: can add a move with video, browse, search, filter
- Review: can run a full FSRS session with 4 grades
- Flow: can see and navigate the transition graph
- PWA: installable to home screen, works offline
- Zero build step: no `npm install`, no `tsc`, no bundler
- Deployed to a live URL (VPS or Vercel)
