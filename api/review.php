<?php
/**
 * Breakdex — Review API
 *
 * FSRS 2.0 spaced-repetition endpoints.
 *
 * @package Breakdex */

require_once __DIR__ . '/../lib/fsrs.php';

function handle_review(string $action, string $method): void {
    $db = db();

    switch ($action) {
        case 'due':
            get_due_moves($db);
            break;

        case 'grade':
            submit_grade($db);
            break;

        case 'log':
            get_review_log($db);
            break;

        default:
            respond_error('INVALID_ACTION', "Unknown action: {$action}", 400);
    }
}

/**
 * Get moves due for review.
 *
 * Returns moves where scheduled_days <= elapsed_days, plus new moves.
 */
function get_due_moves(PDO $db): void {
    $limit = min((int) ($_GET['limit'] ?? 20), 100);

    $stmt = $db->prepare(
        'SELECT m.*,
                f.stability, f.difficulty, f.scheduled_days, f.elapsed_days, f.state, f.last_review
         FROM moves m
         JOIN fsrs_state f ON f.move_id = m.id
         WHERE f.state = 0
            OR f.scheduled_days <= f.elapsed_days
         ORDER BY
            CASE WHEN f.state = 0 THEN 0 ELSE 1 END,
            f.scheduled_days ASC
         LIMIT ?'
    );
    $stmt->execute([$limit]);
    $moves = $stmt->fetchAll();

    respond(true, [
        'moves'    => $moves,
        'due_count' => count($moves),
    ]);
}

/**
 * Submit a review grade for a move.
 *
 * Body: {move_id, grade} where grade is 1-4 (Again, Hard, Good, Easy)
 */
function submit_grade(PDO $db): void {
    $body  = get_body();
    $move_id = $body['move_id'] ?? '';
    $grade   = (int) ($body['grade'] ?? 0);

    if (!$move_id) {
        respond_error('MISSING_MOVE_ID', 'move_id is required', 400);
    }
    if ($grade < 1 || $grade > 4) {
        respond_error('INVALID_GRADE', 'Grade must be 1 (Again), 2 (Hard), 3 (Good), or 4 (Easy)', 400);
    }

    // Get current FSRS state
    $stmt = $db->prepare('SELECT * FROM fsrs_state WHERE move_id = ?');
    $stmt->execute([$move_id]);
    $state = $stmt->fetch();

    if (!$state) {
        respond_error('NOT_FOUND', "No FSRS state for move: {$move_id}", 404);
    }

    // Compute new state using FSRS
    $result = fsrs_review(
        $state,
        $grade,
        date('Y-m-d H:i:s')
    );

    // Update FSRS state
    $stmt = $db->prepare(
        'UPDATE fsrs_state
         SET stability = ?, difficulty = ?, elapsed_days = ?, scheduled_days = ?,
             state = ?, last_review = ?
         WHERE move_id = ?'
    );
    $stmt->execute([
        $result['stability'],
        $result['difficulty'],
        $result['elapsed_days'],
        $result['scheduled_days'],
        $result['state'],
        $result['last_review'],
        $move_id,
    ]);

    // Log the review
    $stmt = $db->prepare(
        'INSERT INTO review_log (id, move_id, grade, reviewed_at, interval_days, ease_factor, stability, difficulty)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        uuid(),
        $move_id,
        $grade,
        $result['last_review'],
        $result['scheduled_days'],
        $result['ease_factor'] ?? 2.5,
        $result['stability'],
        $result['difficulty'],
    ]);

    respond(true, $result);
}

/**
 * Get review history for a move or globally.
 */
function get_review_log(PDO $db): void {
    $move_id = $_GET['move_id'] ?? '';

    if ($move_id) {
        $stmt = $db->prepare(
            'SELECT * FROM review_log WHERE move_id = ? ORDER BY reviewed_at DESC LIMIT 100'
        );
        $stmt->execute([$move_id]);
    } else {
        $stmt = $db->query(
            'SELECT r.*, m.name as move_name
             FROM review_log r
             JOIN moves m ON m.id = r.move_id
             ORDER BY r.reviewed_at DESC LIMIT 100'
        );
    }

    respond(true, ['reviews' => $stmt->fetchAll()]);
}
