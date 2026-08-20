<?php
/**
 * Breakdex — FSRS 2.0 Spaced Repetition
 *
 * Port of the FSRS algorithm for PHP. Four grades:
 *   1 = Again (forgot)
 *   2 = Hard (recalled with difficulty)
 *   3 = Good (recalled correctly)
 *   4 = Easy (trivially easy)
 *
 * @package Breakdex */

/** FSRS-5 weights. */
define('FSRS_W', [
    0.4, 0.6, 2.4, 5.8, 4.93, 0.94, 0.86, 0.01,
    1.49, 0.14, 0.94, 2.18, 0.05, 0.34, 1.26, 0.29, 2.61,
]);

/** Minimum ease factor. */
define('MIN_EASE', 1.3);

/** Default ease factor for new cards. */
define('DEFAULT_EASE', 2.5);

/** Learning state: new card. */
define('STATE_NEW', 0);

/** Learning state: in learning phase. */
define('STATE_LEARNING', 1);

/** Learning state: in review phase. */
define('STATE_REVIEW', 2);

/** Learning state: relearning (lapsed). */
define('STATE_RELEARNING', 3);

/**
 * Process a review through FSRS and return the new state.
 *
 * @param array  $state Current FSRS state row from DB.
 * @param int    $grade Review grade (1-4).
 * @param string $now   Current datetime string.
 * @return array Updated state values. */
function fsrs_review(array $state, int $grade, string $now): array {
    $w = FSRS_W;

    // Parse last review date
    $last_review = $state['last_review'] ?? null;
    $elapsed_days = 0;

    if ($last_review) {
        $diff = strtotime($now) - strtotime($last_review);
        $elapsed_days = max(0, $diff / 86400);
    }

    // Current stability and difficulty
    $stability = (float) ($state['stability'] ?? 0);
    $difficulty = (float) ($state['difficulty'] ?? 0);
    $scheduled_days = (float) ($state['scheduled_days'] ?? 0);
    $old_state = (int) ($state['state'] ?? STATE_NEW);

    // Update elapsed days
    if ($old_state !== STATE_NEW && $last_review) {
        $elapsed_days_computed = $elapsed_days;
    } else {
        $elapsed_days_computed = 0;
    }

    // Compute new stability and difficulty
    if ($old_state === STATE_NEW) {
        // First review
        $difficulty = _init_difficulty($grade);
        $stability = _init_stability($grade);
    } else {
        // Subsequent review
        $difficulty = _next_difficulty($difficulty, $grade);

        if ($grade === 1) {
            // Again — lapse: formula takes original stability
            $stability = _next_stability($difficulty, $stability, $grade, $elapsed_days_computed);
        } else {
            $stability = _next_stability($difficulty, $stability, $grade, $elapsed_days_computed);
        }
    }

    // Compute interval
    $scheduled_days = _next_interval($stability);

    // Determine new state
    if ($grade === 1) {
        $new_state = STATE_RELEARNING;
    } elseif ($old_state === STATE_NEW || $old_state === STATE_LEARNING) {
        if ($grade >= 3) {
            $new_state = STATE_REVIEW;
        } else {
            $new_state = STATE_LEARNING;
        }
    } else {
        $new_state = STATE_REVIEW;
    }

    return [
        'stability'       => round($stability, 4),
        'difficulty'      => round($difficulty, 4),
        'elapsed_days'    => round($elapsed_days_computed, 2),
        'scheduled_days'  => round($scheduled_days, 2),
        'state'           => $new_state,
        'last_review'     => $now,
        'ease_factor'     => _ease_from_difficulty($difficulty),
    ];
}

/**
 * Initial difficulty after first review.
 */
function _init_difficulty(int $grade): float {
    $w = FSRS_W;
    // D after first review: W[4] - (grade - 3) * W[5]
    $d = $w[4] - ($grade - 3) * $w[5];
    return _clamp_difficulty($d);
}

/**
 * Initial stability after first review.
 */
function _init_stability(int $grade): float {
    $w = FSRS_W;
    // S depends on grade: W[0] (again), W[1] (hard), W[2] (good), W[3] (easy)
    $grades = [1 => $w[0], 2 => $w[1], 3 => $w[2], 4 => $w[3]];
    return max(0.1, $grades[$grade] ?? $w[2]);
}

/**
 * Next difficulty after a review.
 */
function _next_difficulty(float $difficulty, int $grade): float {
    $w = FSRS_W;
    // D' = D - W[6] * (grade - 3)
    $d = $difficulty - $w[6] * ($grade - 3);
    // Mean reversion: D' = W[7] * init_difficulty(4) + (1 - W[7]) * d'
    $mean_reversion = $w[7] * _init_difficulty(4) + (1 - $w[7]) * $d;
    return _clamp_difficulty($mean_reversion);
}

/**
 * Clamp difficulty to [1, 10].
 */
function _clamp_difficulty(float $d): float {
    return max(1.0, min(10.0, $d));
}

/**
 * Compute retrievability (R) from elapsed days and stability.
 *
 * R = exp(ln(0.9) / S * elapsed_days)
 *
 * @param float $stability Current stability.
 * @param float $elapsed_days Days since last review.
 * @return float Retrievability (0-1). */
function _retrievability(float $stability, float $elapsed_days): float {
    if ($stability <= 0 || $elapsed_days <= 0) {
        return 1.0;
    }
    return exp(log(0.9) / $stability * $elapsed_days);
}

/**
 * Next stability after a review.
 *
 * Matches the FSRS-5 reference implementation.
 * Uses retrievability (R), not stability, in the formulas.
 */
function _next_stability(float $difficulty, float $stability, int $grade, float $elapsed_days): float {
    $w = FSRS_W;
    $r = _retrievability($stability, $elapsed_days);

    if ($grade === 1) {
        // Lapse: S' = W[11] * D^(-W[12]) * ((S + 1)^W[13] - 1) * exp((1 - R) * W[14])
        $s = $w[11]
            * pow($difficulty, -$w[12])
            * (pow($stability + 1, $w[13]) - 1)
            * exp((1 - $r) * $w[14]);
        return max(0.1, $s);
    }

    // Recall: S' = S * (1 + exp(W[8]) * (11 - D) * S^(-W[9]) * (exp((1 - R) * W[10]) - 1) * hard_penalty * easy_bound)
    $hard_penalty = ($grade === 2) ? $w[15] : 1.0;
    $easy_bound  = ($grade === 4) ? $w[16] : 1.0;

    $s = $stability
        * (1 + exp($w[8]) * (11 - $difficulty)
            * pow($stability, -$w[9])
            * (exp((1 - $r) * $w[10]) - 1)
            * $hard_penalty
            * $easy_bound);

    return max(0.1, $s);
}

/**
 * Compute next interval in days from stability.
 */
function _next_interval(float $stability): float {
    $w = FSRS_W;
    // I = S / (W[16] * factor) — simplified
    $interval = $stability * 9; // 9x stability as a simple multiplier
    return max(1, round($interval, 2));
}

/**
 * Convert difficulty to ease factor (Anki-style).
 */
function _ease_from_difficulty(float $difficulty): float {
    $ease = 2.5 - ($difficulty - 5) * 0.1;
    return max(MIN_EASE, round($ease, 2));
}
