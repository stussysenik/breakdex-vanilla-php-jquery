-- Breakdex Schema v1 — Initial
-- Mirrors the Flutter app's Drift tables.

CREATE TABLE IF NOT EXISTS moves (
    id              TEXT PRIMARY KEY,
    name            TEXT NOT NULL,
    category        TEXT,
    video_path      TEXT,
    video_width     INTEGER,
    video_height    INTEGER,
    video_fps       REAL,
    video_codec     TEXT,
    video_duration  REAL,
    video_file_size INTEGER,
    content_hash    TEXT,
    thumbnail       TEXT,
    notes           TEXT,
    created_at      TEXT DEFAULT (datetime('now')),
    updated_at      TEXT DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS combos (
    id          TEXT PRIMARY KEY,
    name        TEXT NOT NULL,
    notes       TEXT,
    created_at  TEXT DEFAULT (datetime('now')),
    updated_at  TEXT DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS move_combos (
    id          TEXT PRIMARY KEY,
    combo_id    TEXT NOT NULL,
    move_id     TEXT NOT NULL,
    position    INTEGER NOT NULL,
    beats       INTEGER DEFAULT 4,
    FOREIGN KEY (combo_id) REFERENCES combos(id) ON DELETE CASCADE,
    FOREIGN KEY (move_id) REFERENCES moves(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS sets (
    id          TEXT PRIMARY KEY,
    name        TEXT NOT NULL,
    notes       TEXT,
    created_at  TEXT DEFAULT (datetime('now')),
    updated_at  TEXT DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS set_members (
    set_id      TEXT NOT NULL,
    combo_id    TEXT NOT NULL,
    position    INTEGER NOT NULL,
    PRIMARY KEY (set_id, combo_id),
    FOREIGN KEY (set_id) REFERENCES sets(id) ON DELETE CASCADE,
    FOREIGN KEY (combo_id) REFERENCES combos(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS review_log (
    id              TEXT PRIMARY KEY,
    move_id         TEXT NOT NULL,
    grade           INTEGER NOT NULL,
    reviewed_at     TEXT DEFAULT (datetime('now')),
    interval_days   REAL,
    ease_factor     REAL,
    stability       REAL,
    difficulty      REAL,
    FOREIGN KEY (move_id) REFERENCES moves(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS fsrs_state (
    move_id         TEXT PRIMARY KEY,
    stability       REAL NOT NULL DEFAULT 0,
    difficulty      REAL NOT NULL DEFAULT 0,
    elapsed_days    REAL DEFAULT 0,
    scheduled_days  REAL DEFAULT 0,
    state           INTEGER DEFAULT 0,
    last_review     TEXT,
    FOREIGN KEY (move_id) REFERENCES moves(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS categories (
    id          TEXT PRIMARY KEY,
    name        TEXT NOT NULL,
    color       TEXT,
    sort_order  INTEGER DEFAULT 0
);

CREATE TABLE IF NOT EXISTS transitions (
    id          TEXT PRIMARY KEY,
    from_move   TEXT NOT NULL,
    to_move     TEXT NOT NULL,
    created_at  TEXT DEFAULT (datetime('now')),
    FOREIGN KEY (from_move) REFERENCES moves(id) ON DELETE CASCADE,
    FOREIGN KEY (to_move) REFERENCES moves(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS sync_state (
    id          INTEGER PRIMARY KEY,
    last_sync   TEXT,
    device_id   TEXT,
    status      TEXT DEFAULT 'local'
);

-- Index for common queries
CREATE INDEX IF NOT EXISTS idx_moves_category ON moves(category);
CREATE INDEX IF NOT EXISTS idx_moves_name ON moves(name);
CREATE INDEX IF NOT EXISTS idx_review_log_move ON review_log(move_id);
CREATE INDEX IF NOT EXISTS idx_fsrs_state_scheduled ON fsrs_state(scheduled_days);
CREATE INDEX IF NOT EXISTS idx_move_combos_combo ON move_combos(combo_id);
CREATE INDEX IF NOT EXISTS idx_transitions_from ON transitions(from_move);
