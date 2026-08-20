# Breakdex — Vanilla PHP + jQuery

A pocket video database for dance moves. Built with zero dependencies,
zero build steps, deploy anywhere.

## Stack

| Layer | Technology |
|-------|-----------|
| Backend | Vanilla PHP 8+ with PDO + SQLite |
| Frontend | jQuery 3.7 + Vanilla JS |
| CSS | Plain CSS with custom properties (design tokens) |
| Mobile | PWA (installable, offline-capable) |
| Deploy | Any $5 VPS or shared hosting |

## Run Locally

```bash
# Start the built-in PHP server
php -S localhost:8080 -t public public/router.php

# Open http://localhost:8080
```

No `npm install`. No `composer install`. No build step.

## Run Tests

```bash
php tests/run.php
```

## Project Structure

```
breakdex-vanilla-php-jquery/
├── index.php              # Front controller (single entry point)
├── api/                   # API handlers
│   ├── moves.php          # Move CRUD + video upload
│   ├── combos.php         # Combo CRUD
│   ├── sets.php           # Set CRUD
│   ├── categories.php     # Category management
│   ├── review.php         # FSRS 2.0 review endpoints
│   ├── sync.php           # Sync status
│   └── stats.php          # Aggregated statistics
├── lib/
│   ├── db.php             # PDO + SQLite + migrations
│   └── fsrs.php           # FSRS 2.0 spaced-repetition algorithm
├── schema/                # SQLite migration files
│   ├── 001_initial.sql    # All tables
│   └── 002_seed.sql       # Default categories
├── public/                # Web root
│   ├── index.html         # SPA shell
│   ├── router.php         # PHP built-in server router
│   ├── .htaccess          # Apache rewrite rules
│   ├── sw.js              # Service worker (PWA)
│   ├── manifest.webmanifest
│   ├── css/               # Stylesheets
│   │   ├── style.css      # Design tokens + reset
│   │   ├── frame.css      # Stacked-papers layout
│   │   ├── nav.css        # Bottom nav bar
│   │   └── components.css # Cards, buttons, forms, modals
│   ├── js/
│   │   ├── app.js         # Hash router + bootstrap
│   │   ├── api.js         # API client wrapper
│   │   ├── fsrs.js        # FSRS 2.0 (JS port)
│   │   ├── toast.js       # Toast notifications
│   │   ├── screens.js     # Screen registry + lifecycle
│   │   └── screens/       # Individual screen modules
│   │       ├── arsenal.js
│   │       ├── review.js
│   │       ├── flow.js
│   │       ├── stats.js
│   │       ├── lab.js
│   │       ├── battle.js
│   │       ├── settings.js
│   │       └── move_detail.js
│   ├── icons/             # PWA icons
│   └── videos/            # Uploaded video storage
├── data/                  # SQLite database (gitignored)
├── tests/
│   └── run.php            # Test runner (FSRS, UUID, DB)
└── openspec/              # OpenSpec change documents
    └── changes/
        └── build-vanilla-php-jquery-breakdex/
            ├── proposal.md
            ├── design.md
            ├── tasks.md
            └── specs/
```

## Features

- **Arsenal** — Browse moves by grid, search, filter by category, add with video
- **Review** — FSRS 2.0 spaced repetition with 4 grades
- **Flow** — SVG move-to-move transition graph
- **Stats** — Card counts, retention, streak tracking
- **Lab** — Quicklog, streak counter, aura system
- **Battle** — Head-to-head move comparison
- **Settings** — Theme, categories, data export
- **PWA** — Installable, offline-capable, instant updates

## API Endpoints

| Route | Actions |
|-------|---------|
| `moves` | `list`, `get`, `create`, `update`, `delete` |
| `combos` | `list`, `get`, `create`, `update`, `delete` |
| `sets` | `list`, `get`, `create`, `update`, `delete` |
| `categories` | `list`, `create`, `update`, `delete` |
| `review` | `due`, `grade`, `log` |
| `sync` | `status`, `enable`, `disable` |
| `stats` | `overview` |

## Design Doctrine

Follows **Face Law** — six checkable rules for chrome essentialism:

1. One frame — every screen uses `.app-frame`
2. One primary action per content band
3. Monochrome carries, color marks state
4. A control shows its value
5. A new control displaces one
6. Density from tokens only

## License

ISC
