-- Breakdex Schema v2 — Seed Default Categories

INSERT OR IGNORE INTO categories (id, name, color, sort_order) VALUES
    ('cat-power',    'Power',    '#e11d48', 1),
    ('cat-footwork', 'Footwork', '#f59e0b', 2),
    ('cat-freezes',  'Freezes',  '#22c55e', 3),
    ('cat-toprock',  'Toprock',  '#3b82f6', 4),
    ('cat-flips',    'Flips',    '#a855f7', 5);
