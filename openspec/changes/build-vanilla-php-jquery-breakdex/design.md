# Design — Vanilla PHP + jQuery Breakdex

## Architecture Overview

```
┌─────────────────────────────────────────────────────┐
│  Browser (jQuery SPA)                                │
│  ┌─────────┐ ┌──────────┐ ┌──────────────────────┐ │
│  │ Router  │ │ Screens  │ │ API Client ($.get)   │ │
│  │ (hash)  │ │ (9 mods) │ │                      │ │
│  └────┬────┘ └────┬─────┘ └──────────┬───────────┘ │
│       │           │                  │              │
│  ─────┴───────────┴──────────────────┴──────────── │
│                    │ AJAX (JSON)                    │
└────────────────────┼────────────────────────────────┘
                     │
┌────────────────────┼────────────────────────────────┐
│  PHP (index.php)   │                                │
│  ┌─────────────────▼────────────────────────────┐  │
│  │  Front Controller → Route → Handler → JSON   │  │
│  └─────────────────┬────────────────────────────┘  │
│                    │                                │
│  ┌─────────────────▼────────────────────────────┐  │
│  │  SQLite (PDO)                                │  │
│  │  moves, combos, sets, move_combos,          │  │
│  │  review_log, categories, sync_state         │  │
│  └──────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────┘
```

## Routing

**Frontend**: Hash-based (`#/arsenal`, `#/review/123`, `#/flow`). A simple router listens
for `hashchange`, parses the route, and mounts the appropriate screen module. No library,
~30 lines of JS.

**Backend**: Single `index.php` parses `$_GET['route']` (or `PATH_INFO`) and dispatches to
a handler function. Clean URLs via `.htaccess` rewrite (Apache) or `php -S` dev server.

```php
// index.php
$route = $_GET['route'] ?? 'arsenal';
switch ($route) {
    case 'moves':    handle_moves(); break;
    case 'combos':   handle_combos(); break;
    case 'review':   handle_review(); break;
    // ...
    default:         handle_404();
}
```

## Data Model

Mirrors Flutter's Drift schema. Key tables:

```sql
CREATE TABLE moves (
    id TEXT PRIMARY KEY,
    name TEXT NOT NULL,
    category TEXT,
    video_path TEXT,
    video_width INTEGER,
    video_height INTEGER,
    video_fps REAL,
    video_codec TEXT,
    video_duration REAL,
    video_file_size INTEGER,
    content_hash TEXT,
    notes TEXT,
    created_at TEXT DEFAULT (datetime('now')),
    updated_at TEXT DEFAULT (datetime('now'))
);

CREATE TABLE combos (
    id TEXT PRIMARY KEY,
    name TEXT NOT NULL,
    notes TEXT,
    created_at TEXT DEFAULT (datetime('now')),
    updated_at TEXT DEFAULT (datetime('now'))
);

CREATE TABLE move_combos (
    id TEXT PRIMARY KEY,
    combo_id TEXT NOT NULL,
    move_id TEXT NOT NULL,
    position INTEGER NOT NULL,
    beats INTEGER DEFAULT 4,
    FOREIGN KEY (combo_id) REFERENCES combos(id),
    FOREIGN KEY (move_id) REFERENCES moves(id)
);

CREATE TABLE sets (
    id TEXT PRIMARY KEY,
    name TEXT NOT NULL,
    notes TEXT,
    created_at TEXT DEFAULT (datetime('now'))
);

CREATE TABLE set_members (
    set_id TEXT,
    combo_id TEXT,
    position INTEGER,
    PRIMARY KEY (set_id, combo_id)
);

CREATE TABLE review_log (
    id TEXT PRIMARY KEY,
    move_id TEXT NOT NULL,
    grade INTEGER NOT NULL,  -- 1=Again, 2=Hard, 3=Good, 4=Easy
    reviewed_at TEXT DEFAULT (datetime('now')),
    interval_days REAL,
    ease_factor REAL,
    stability REAL,
    difficulty REAL,
    FOREIGN KEY (move_id) REFERENCES moves(id)
);

CREATE TABLE fsrs_state (
    move_id TEXT PRIMARY KEY,
    stability REAL NOT NULL,
    difficulty REAL NOT NULL,
    elapsed_days REAL DEFAULT 0,
    scheduled_days REAL DEFAULT 0,
    state INTEGER DEFAULT 0,  -- 0=new, 1=learning, 2=review, 3=relearning
    last_review TEXT,
    FOREIGN KEY (move_id) REFERENCES moves(id)
);

CREATE TABLE categories (
    id TEXT PRIMARY KEY,
    name TEXT NOT NULL,
    color TEXT,
    sort_order INTEGER DEFAULT 0
);

CREATE TABLE sync_state (
    id INTEGER PRIMARY KEY,
    last_sync TEXT,
    device_id TEXT,
    status TEXT DEFAULT 'local'
);
```

## Screen Module Pattern

Each screen is a JS object with `mount(params)` and `unmount()` functions:

```js
// public/js/screens/arsenal.js
var ArsenalScreen = {
    mount: function(params) {
        var $content = $('#content');
        $content.html('<h1>Arsenal</h1><div class="move-grid"></div>');
        this.loadMoves();
    },

    loadMoves: function() {
        $.getJSON('/index.php?route=moves', function(data) {
            var $grid = $('.move-grid');
            data.moves.forEach(function(move) {
                $grid.append(
                    '<div class="move-card" data-id="' + move.id + '">' +
                    '<video src="' + move.video_path + '" muted preload="metadata"></video>' +
                    '<span class="move-name">' + move.name + '</span>' +
                    '</div>'
                );
            });
        });
    },

    unmount: function() {
        $('#content').empty();
    }
};
```

## API Response Format

Every endpoint returns JSON with a consistent envelope:

```json
{
    "ok": true,
    "data": { ... },
    "error": null
}
```

Error:
```json
{
    "ok": false,
    "data": null,
    "error": { "code": "NOT_FOUND", "message": "Move not found" }
}
```

## Video Storage

Videos stored in `public/videos/{content_hash}.mp4`. Database stores relative path.
Import flow:

1. User picks file (file input or camera capture)
2. File uploaded via `multipart/form_data` to `index.php?route=moves&action=create`
3. Server validates (size limit, mime type), generates UUID + content hash
4. Saves to `public/videos/{hash}.mp4`
5. Returns move JSON with `video_path: "/videos/{hash}.mp4"`

No transcoding. No ffmpeg. Original bytes preserved.

## FSRS 2.0 Implementation

Ported from the Dart `fsrs` package. Core algorithm in `public/js/fsrs.js`:

```js
var FSRS = {
    // FSRS-5 parameters
    w: [0.4, 0.6, 2.4, 5.8, 4.93, 0.94, 0.86, 0.01, 1.49, 0.14, 0.94, 2.18, 0.05, 0.34, 1.26, 0.29, 2.61],

    createState: function() {
        return {
            stability: 0,
            difficulty: 0,
            elapsed_days: 0,
            scheduled_days: 0,
            state: 0,  // new
            last_review: null
        };
    },

    review: function(state, grade, reviewedAt) {
        // ... FSRS-5 algorithm implementation
        // Returns updated state with new stability, difficulty, interval
    }
};
```

## Design Tokens (CSS Custom Properties)

```css
:root {
    /* Colors */
    --color-bg: #0a0a0a;
    --color-surface: #141414;
    --color-surface-2: #1f1f1f;
    --color-text: #fafafa;
    --color-text-muted: #888;
    --color-accent: #e11d48;
    --color-success: #22c55e;
    --color-warning: #f59e0b;

    /* Spacing (8pt grid) */
    --space-1: 4px;
    --space-2: 8px;
    --space-3: 12px;
    --space-4: 16px;
    --space-6: 24px;
    --space-8: 32px;
    --space-12: 48px;

    /* Type */
    --font-sans: -apple-system, BlinkMacSystemFont, 'Segoe UI', system-ui, sans-serif;
    --font-mono: 'SF Mono', 'Fira Code', monospace;
    --text-xs: 12px;
    --text-sm: 14px;
    --text-base: 16px;
    --text-lg: 20px;
    --text-xl: 24px;
    --text-2xl: 32px;

    /* Radius */
    --radius-sm: 4px;
    --radius-md: 8px;
    --radius-lg: 12px;

    /* Layout */
    --header-height: 56px;
    --nav-height: 56px;
    --content-max: 720px;
}
```

## Face Law Conformance

Six rules, stated as CSS/JS checks:

1. **One frame**: Every screen uses `.app-frame` with `.header`, `.content`, `.nav` bands.
   A screen that builds its own header is a violation.

2. **One primary action**: The content band has one visually-dominant action. Secondary
   actions are ghost buttons.

3. **Monochrome carries, color marks state**: Default palette is near-black/white. Color
   (accent red) only appears for state (due now, overdue, success).

4. **A control shows its value**: A filter chip shows the current filter. A sync toggle
   shows current state.

5. **A new control displaces one**: The nav has 5 icons max. Adding a sixth requires
   removing one.

6. **Density from tokens only**: All spacing resolves to `--space-*` variables. No
   hardcoded pixel values in screen CSS.

## Dev Workflow

```bash
# Start dev server (PHP built-in, zero config)
php -S localhost:8080

# That's it. Open http://localhost:8080
```

No `npm install`, no `npm run dev`, no watcher needed (PHP serves files directly).

## Deploy

```bash
# Any of these work:
rsync -avz ./ user@your-vps:/var/www/breakdex/   # $5 DigitalOcean droplet
# or
vercel --prod                                       # Vercel (static + PHP via serverless)
# or
ftp upload                                          # Shared hosting

# Database: SQLite file, just copy it with the deploy
```

## Sync Strategy (Future)

When enabled, the sync layer:

1. Reads local SQLite changes (dirty flag per row)
2. Pushes to Appwrite via JS SDK
3. Pulls remote changes
4. Reconciles with LWW (last-write-wins) + tombstones
5. Updates local SQLite

Sync is **always optional**. The app is fully functional offline. No account required
to start using.
