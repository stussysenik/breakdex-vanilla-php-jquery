<?php
/**
 * Breakdex — Stats API
 *
 * Aggregated statistics for the stats screen.
 *
 * @package Breakdex */

function handle_stats(string $action, string $method): void {
    $db = db();

    switch ($action) {
        case 'overview':
            // Card counts by state
            $stmt = $db->query(
                'SELECT state, COUNT(*) as count FROM fsrs_state GROUP BY state'
            );
            $by_state = [];
            while ($row = $stmt->fetch()) {
                $by_state[$row['state']] = (int) $row['count'];
            }

            // Total moves
            $total_moves = (int) $db->query('SELECT COUNT(*) FROM moves')->fetchColumn();

            // Total reviews
            $total_reviews = (int) $db->query('SELECT COUNT(*) FROM review_log')->fetchColumn();

            // Reviews per day (last 30 days)
            $stmt = $db->prepare(
                "SELECT date(reviewed_at) as day, COUNT(*) as count
                 FROM review_log
                 WHERE reviewed_at >= datetime('now', '-30 days')
                 GROUP BY date(reviewed_at)
                 ORDER BY day ASC"
            );
            $stmt->execute();
            $daily = $stmt->fetchAll();

            // Grade distribution
            $stmt = $db->query(
                'SELECT grade, COUNT(*) as count FROM review_log GROUP BY grade ORDER BY grade'
            );
            $grades = [];
            while ($row = $stmt->fetch()) {
                $grades[$row['grade']] = (int) $row['count'];
            }

            // Current streak (consecutive days with at least 1 review)
            $streak = compute_streak($db);

            respond(true, [
                'total_moves'   => $total_moves,
                'total_reviews' => $total_reviews,
                'by_state'      => $by_state,
                'daily'         => $daily,
                'grades'        => $grades,
                'streak'        => $streak,
            ]);
            break;

        default:
            respond_error('INVALID_ACTION', "Unknown action: {$action}", 400);
    }
}

/**
 * Compute the current review streak in days.
 *
 * @param PDO $db Connection.
 * @return int Streak count. */
function compute_streak(PDO $db): int {
    $stmt = $db->query(
        "SELECT DISTINCT date(reviewed_at) as day
         FROM review_log
         ORDER BY day DESC"
    );
    $days = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (empty($days)) {
        return 0;
    }

    $streak = 1;
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));

    // Check if streak is active (reviewed today or yesterday)
    if ($days[0] !== $today && $days[0] !== $yesterday) {
        return 0;
    }

    for ($i = 0; $i < count($days) - 1; $i++) {
        $current = strtotime($days[$i]);
        $next    = strtotime($days[$i + 1]);
        $diff    = ($current - $next) / 86400;

        if ($diff <= 1.5) {
            $streak++;
        } else {
            break;
        }
    }

    return $streak;
}
