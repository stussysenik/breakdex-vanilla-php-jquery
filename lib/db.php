<?php
/**
 * Breakdex — Database Layer
 *
 * PDO + SQLite connection with auto-migration.
 *
 * @package Breakdex */

/** Shared PDO instance. */
static $db = null;

/**
 * Get the shared database connection.
 *
 * @return PDO Active connection. */
function db(): PDO {
    global $db;

    if ($db !== null) {
        return $db;
    }

    $dir  = dirname(__DIR__) . '/data';
    $path = $dir . '/breakdex.db';

    // Create data directory if missing
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $is_new = !file_exists($path);

    $db = new PDO('sqlite:' . $path);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

    // Performance pragmas
    $db->exec('PRAGMA journal_mode = WAL');
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec('PRAGMA synchronous = NORMAL');

    // Run migrations on first connect
    run_migrations($db);

    return $db;
}

/**
 * Run pending migration files from schema/.
 *
 * @param PDO $db Connection. */
function run_migrations(PDO $db): void {
    // Ensure schema tracking table
    $db->exec(
        "CREATE TABLE IF NOT EXISTS schema_version (
            id INTEGER PRIMARY KEY,
            version INTEGER DEFAULT 0
        )"
    );

    // Get current version
    $stmt = $db->query('SELECT version FROM schema_version WHERE id = 1');
    $current = (int) ($stmt->fetchColumn() ?? 0);

    // Load and sort migration files
    $dir   = __DIR__ . '/../schema';
    $files = glob($dir . '/*.sql');
    sort($files);

    foreach ($files as $file) {
        // Extract version number from filename: 001_initial.sql → 1
        $basename = basename($file);
        if (!preg_match('/^(\d+)_/', $basename, $matches)) {
            continue;
        }
        $version = (int) $matches[1];

        if ($version > $current) {
            $sql = file_get_contents($file);
            try {
                $db->exec($sql);

                // Update version
                $db->exec(
                    "INSERT INTO schema_version (id, version) VALUES (1, {$version})
                     ON CONFLICT(id) DO UPDATE SET version = {$version}"
                );
            } catch (PDOException $e) {
                error_log("Migration {$basename} failed: " . $e->getMessage());
                throw $e;
            }
        }
    }
}
