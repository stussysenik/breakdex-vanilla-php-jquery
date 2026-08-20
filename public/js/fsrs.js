/**
 * Breakdex — FSRS 2.0 (JavaScript Port)
 *
 * Spaced-repetition algorithm. Mirrors the PHP implementation.
 * Four grades: 1=Again, 2=Hard, 3=Good, 4=Easy.
 *
 * @package Breakdex */

var FSRS = (function () {

    // FSRS-5 weights
    var W = [0.4, 0.6, 2.4, 5.8, 4.93, 0.94, 0.86, 0.01,
             1.49, 0.14, 0.94, 2.18, 0.05, 0.34, 1.26, 0.29, 2.61];

    var STATE_NEW = 0;
    var STATE_LEARNING = 1;
    var STATE_REVIEW = 2;
    var STATE_RELEARNING = 3;

    /**
     * Process a review.
     *
     * @param {object} state Current state {stability, difficulty, scheduled_days, elapsed_days, state, last_review}.
     * @param {number} grade 1-4.
     * @param {string} now   ISO datetime.
     * @return {object} Updated state. */
    function review(state, grade, now) {
        state = state || {};
        var last_review = state.last_review || null;

        // Compute elapsed days
        var elapsed_days_computed = 0;
        if (last_review) {
            var diff = new Date(now) - new Date(last_review);
            elapsed_days_computed = Math.max(0, diff / 86400000);
        }

        var stability = state.stability || 0;
        var difficulty = state.difficulty || 0;
        var scheduled_days = state.scheduled_days || 0;
        var old_state = state.state || STATE_NEW;

        // Update elapsed days for non-new cards
        if (old_state !== STATE_NEW && last_review) {
            elapsed_days_computed = elapsed_days_computed;
        } else {
            elapsed_days_computed = 0;
        }

        // Compute new stability and difficulty
        if (old_state === STATE_NEW) {
            difficulty = initDifficulty(grade);
            stability = initStability(grade);
        } else {
            difficulty = nextDifficulty(difficulty, grade);
            if (grade === 1) {
                stability = nextStability(difficulty, stability * 0.5, grade);
            } else {
                stability = nextStability(difficulty, stability, grade);
            }
        }

        // Compute interval
        scheduled_days = nextInterval(stability);

        // Determine new state
        var new_state;
        if (grade === 1) {
            new_state = STATE_RELEARNING;
        } else if (old_state === STATE_NEW || old_state === STATE_LEARNING) {
            new_state = (grade >= 3) ? STATE_REVIEW : STATE_LEARNING;
        } else {
            new_state = STATE_REVIEW;
        }

        return {
            stability: round(stability, 4),
            difficulty: round(difficulty, 4),
            elapsed_days: round(elapsed_days_computed, 2),
            scheduled_days: round(scheduled_days, 2),
            state: new_state,
            last_review: now,
            ease_factor: easeFromDifficulty(difficulty),
        };
    }

    function initDifficulty(grade) {
        var d = W[4] - (grade - 3) * W[5];
        return clampDifficulty(d);
    }

    function initStability(grade) {
        var grades = { 1: W[0], 2: W[1], 3: W[2], 4: W[3] };
        return Math.max(0.1, grades[grade] || W[2]);
    }

    function nextDifficulty(difficulty, grade) {
        var d = difficulty - W[6] * (grade - 3);
        var mean = W[7] * initDifficulty(4) + (1 - W[7]) * d;
        return clampDifficulty(mean);
    }

    function clampDifficulty(d) {
        return Math.max(1.0, Math.min(10.0, d));
    }

    function nextStability(difficulty, stability, grade) {
        var s;
        if (grade === 1) {
            s = W[11]
                * Math.pow(difficulty, -W[12])
                * (Math.pow(stability + W[13], W[14]) - 1)
                * Math.exp((1 - stability) * W[15]);
        } else {
            s = stability
                * (1 + Math.exp(W[8]) * (11 - difficulty)
                    * Math.pow(stability, -W[9])
                    * (Math.exp((1 - stability) * W[10]) - 1));
        }
        return Math.max(0.1, s);
    }

    function nextInterval(stability) {
        var interval = stability * 9;
        return Math.max(1, Math.round(interval * 100) / 100);
    }

    function easeFromDifficulty(difficulty) {
        var ease = 2.5 - (difficulty - 5) * 0.1;
        return Math.max(1.3, Math.round(ease * 100) / 100);
    }

    function round(val, decimals) {
        var f = Math.pow(10, decimals);
        return Math.round(val * f) / f;
    }

    /**
     * Get a human-readable interval label.
     *
     * @param {number} days Interval in days.
     * @return {string} Label like "1d", "3d", "1.5mo". */
    function intervalLabel(days) {
        if (days < 1) return Math.round(days * 24) + 'h';
        if (days < 30) return days + 'd';
        if (days < 365) return Math.round(days / 30 * 10) / 10 + 'mo';
        return Math.round(days / 365 * 10) / 10 + 'y';
    }

    return {
        review: review,
        intervalLabel: intervalLabel,
        STATE_NEW: STATE_NEW,
        STATE_LEARNING: STATE_LEARNING,
        STATE_REVIEW: STATE_REVIEW,
        STATE_RELEARNING: STATE_RELEARNING,
    };
})();
