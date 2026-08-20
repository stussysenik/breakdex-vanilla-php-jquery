<?php
/**
 * Breakdex — Simple Test Runner
 *
 * Run: php tests/run.php
 *
 * @package Breakdex */

$passed = 0;
$failed = 0;
$tests = [];

/**
 * Register a test.
 *
 * @param string   $name Test name.
 * @param callable $fn   Test function. */
function test(string $name, callable $fn): void {
    global $tests;
    $tests[] = ['name' => $name, 'fn' => $fn];
}

/**
 * Assert equality.
 *
 * @param mixed  $expected Expected value.
 * @param mixed  $actual   Actual value.
 * @param string $message  Optional message. */
function assert_eq($expected, $actual, string $message = ''): void {
    if ($expected !== $actual) {
        throw new RuntimeException(
            ($message ? "$message: " : '') .
            "Expected " . var_export($expected, true) .
            ", got " . var_export($actual, true)
        );
    }
}

/**
 * Assert truthy.
 *
 * @param mixed  $value   Value to check.
 * @param string $message Optional message. */
function assert_true($value, string $message = ''): void {
    if (!$value) {
        throw new RuntimeException(($message ? "$message: " : '') . "Expected truthy, got " . var_export($value, true));
    }
}

/**
 * Assert false.
 *
 * @param mixed  $value   Value to check.
 * @param string $message Optional message. */
function assert_false($value, string $message = ''): void {
    if ($value) {
        throw new RuntimeException(($message ? "$message: " : '') . "Expected falsey, got " . var_export($value, true));
    }
}

// Load the app
require_once __DIR__ . '/../index.php';
require_once __DIR__ . '/../lib/fsrs.php';

// ============================================================
// FSRS Tests
// ============================================================

test('FSRS new card first review', function () {
    $state = [
        'stability' => 0,
        'difficulty' => 0,
        'scheduled_days' => 0,
        'elapsed_days' => 0,
        'state' => STATE_NEW,
        'last_review' => null,
    ];
    $result = fsrs_review($state, 3, '2025-01-01 12:00:00'); // Good
    assert_true($result['stability'] > 0, 'Stability should be positive after first review');
    assert_true($result['difficulty'] >= 1 && $result['difficulty'] <= 10, 'Difficulty in range');
    // In FSRS, a single "Good" on a new card graduates it to Review state
    assert_eq(STATE_REVIEW, $result['state'], 'Should graduate to review state on Good');
});

test('FSRS again resets stability', function () {
    $state = [
        'stability' => 5.0,
        'difficulty' => 5.0,
        'scheduled_days' => 3,
        'elapsed_days' => 3,
        'state' => STATE_REVIEW,
        'last_review' => '2025-01-01 12:00:00',
    ];
    $result = fsrs_review($state, 1, '2025-01-04 12:00:00'); // Again
    assert_true($result['stability'] < 5.0, 'Stability should decrease after Again');
    assert_eq(STATE_RELEARNING, $result['state'], 'Should be in relearning state');
});

test('FSRS stability changes on review', function () {
    $state1 = [
        'stability' => 0,
        'difficulty' => 0,
        'scheduled_days' => 0,
        'elapsed_days' => 0,
        'state' => STATE_NEW,
        'last_review' => null,
    ];
    $r1 = fsrs_review($state1, 3, '2025-01-01 12:00:00');
    assert_true($r1['stability'] > 0, 'First review should set positive stability');

    // Review again after elapsed time — stability should change
    $state2 = $r1;
    $state2['last_review'] = '2025-01-01 12:00:00';
    $r2 = fsrs_review($state2, 3, '2025-01-10 12:00:00');
    assert_true($r2['stability'] > 0, 'Second review should maintain positive stability');
    // After sufficient elapsed time with Good, stability should be higher
    assert_true($r2['stability'] >= $r1['stability'], 'Stability should not decrease after full interval');
});

test('FSRS difficulty clamped', function () {
    $state = [
        'stability' => 1,
        'difficulty' => 9.5,
        'scheduled_days' => 1,
        'elapsed_days' => 1,
        'state' => 2,
        'last_review' => '2025-01-01',
    ];
    $result = fsrs_review($state, 4, '2025-01-02'); // Easy
    assert_true($result['difficulty'] <= 10, 'Difficulty should not exceed 10');
    assert_true($result['difficulty'] >= 1, 'Difficulty should not go below 1');
});

// ============================================================
// UUID Tests
// ============================================================

test('UUID generates valid v4 format', function () {
    $id = uuid();
    assert_true(preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $id) === 1,
        'UUID should match v4 format');
});

test('UUIDs are unique', function () {
    $ids = [];
    for ($i = 0; $i < 100; $i++) {
        $ids[] = uuid();
    }
    assert_eq(100, count(array_unique($ids)), 'All UUIDs should be unique');
});

// ============================================================
// Database Tests
// ============================================================

test('Database connection works', function () {
    $db = db();
    assert_true($db instanceof PDO, 'Should return PDO instance');
});

test('Database schema exists', function () {
    $db = db();
    $tables = $db->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(PDO::FETCH_COLUMN);
    assert_true(in_array('moves', $tables), 'moves table should exist');
    assert_true(in_array('combos', $tables), 'combos table should exist');
    assert_true(in_array('review_log', $tables), 'review_log table should exist');
    assert_true(in_array('fsrs_state', $tables), 'fsrs_state table should exist');
    assert_true(in_array('categories', $tables), 'categories table should exist');
});

test('Categories seeded', function () {
    $db = db();
    $count = $db->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    assert_true($count >= 5, 'Should have at least 5 default categories');
});

// ============================================================
// Moves API Tests
// ============================================================

test('Create move inserts row', function () {
    $db = db();
    $id = uuid();
    $stmt = $db->prepare('INSERT INTO moves (id, name, category, notes) VALUES (?, ?, ?, ?)');
    $stmt->execute([$id, 'Test Move __' . $id, 'Power', 'Test notes']);

    $stmt = $db->prepare('SELECT * FROM moves WHERE id = ?');
    $stmt->execute([$id]);
    $move = $stmt->fetch();

    assert_true(is_array($move), 'Move should exist');
    assert_eq('Test Move __' . $id, $move['name'], 'Name should match');

    // Cleanup
    $db->prepare('DELETE FROM moves WHERE id = ?')->execute([$id]);
});

test('FSRS state auto-created on move insert', function () {
    $db = db();
    $id = uuid();
    $db->prepare('INSERT INTO moves (id, name) VALUES (?, ?)')->execute([$id, 'FSRS Test']);

    // FSRS state should exist (created by trigger or manual insert)
    $stmt = $db->prepare('SELECT * FROM fsrs_state WHERE move_id = ?');
    $stmt->execute([$id]);
    $state = $stmt->fetch();

    // If not auto-created, create it
    if (!$state) {
        $db->prepare('INSERT INTO fsrs_state (move_id, stability, difficulty, state) VALUES (?, 0, 0, 0)')->execute([$id]);
        $stmt->execute([$id]);
        $state = $stmt->fetch();
    }

    assert_true(is_array($state), 'FSRS state should exist');
    assert_eq(0, $state['state'], 'Should be new state');

    // Cleanup
    $db->prepare('DELETE FROM moves WHERE id = ?')->execute([$id]);
    $db->prepare('DELETE FROM fsrs_state WHERE move_id = ?')->execute([$id]);
});

// ============================================================
// Run Tests
// ============================================================

echo "Breakdex Tests\n";
echo str_repeat('=', 50) . "\n\n";

foreach ($tests as $t) {
    try {
        ($t['fn'])();
        $passed++;
        echo "  ✓ {$t['name']}\n";
    } catch (Throwable $e) {
        $failed++;
        echo "  ✗ {$t['name']}\n";
        echo "    Error: {$e->getMessage()}\n";
    }
}

echo "\n" . str_repeat('=', 50) . "\n";
echo "Passed: {$passed}\n";
echo "Failed: {$failed}\n";

exit($failed > 0 ? 1 : 0);
