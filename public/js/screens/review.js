/**
 * Breakdex — Review Screen
 *
 * FSRS 2.0 spaced-repetition sessions.
 *
 * @package Breakdex */

var ReviewScreen = (function () {

    var dueMoves = [];
    var currentIndex = 0;
    var showAnswer = false;

    return {
        mount: function ($content, params) {
            currentIndex = 0;
            showAnswer = false;
            dueMoves = [];

            $content.html(
                '<div class="loading">' +
                '<div class="loading-spinner"></div>' +
                '<p>Loading reviews...</p>' +
                '</div>'
            );

            this.loadDue();
        },

        unmount: function () {
            $(document).off('review:keydown');
        },

        loadDue: function () {
            var self = this;
            API.get('review', { action: 'due' }).then(function (data) {
                dueMoves = data.moves || [];
                if (dueMoves.length === 0) {
                    self.showPreScreen($('#content'));
                } else {
                    self.showCard($('#content'));
                }
            }).catch(function (err) {
                $('#content').html(
                    '<div class="empty-state">' +
                    '<div class="empty-state-text">Error: ' + (err.message || 'Unknown') + '</div>' +
                    '</div>'
                );
            });
        },

        showPreScreen: function ($content) {
            var count = dueMoves.length;
            $content.html(
                '<div class="empty-state">' +
                '<div class="empty-state-icon">◷</div>' +
                '<div class="empty-state-title">' + (count === 0 ? 'All caught up!' : count + ' moves due') + '</div>' +
                '<div class="empty-state-text">' +
                (count === 0 ? 'No moves ready for review. Check back later!' : 'Review your due moves to keep your memory sharp.') +
                '</div>' +
                (count > 0 ? '<button class="btn btn--primary" id="start-session" style="margin-top:var(--space-6)">Start Session</button>' : '') +
                '</div>'
            );

            if (count > 0) {
                var self = this;
                $content.on('click', '#start-session', function () {
                    currentIndex = 0;
                    showAnswer = false;
                    self.showCard($content);
                });
            }
        },

        showCard: function ($content) {
            if (currentIndex >= dueMoves.length) {
                this.showCompletion($content);
                return;
            }

            var move = dueMoves[currentIndex];
            showAnswer = false;

            $content.html(
                '<div class="section">' +
                '<div class="video-player">' +
                '<video src="' + (move.video_path || '') + '" id="review-video" playsinline controls></video>' +
                '</div>' +
                '</div>' +
                '<div class="section" id="answer-section" hidden>' +
                '<div style="text-align:center;margin-bottom:var(--space-4)">' +
                '<h2 style="font-size:var(--text-2xl);margin-bottom:var(--space-1)">' + escapeHTML(move.name) + '</h2>' +
                '<p style="color:var(--color-text-muted)">' + (move.category || '') + '</p>' +
                '</div>' +
                '<div class="grade-buttons">' +
                '<button class="grade-btn grade-btn--again" data-grade="1">' +
                '<span class="grade-btn-label">Again</span>' +
                '<span class="grade-btn-interval">' + FSRS.intervalLabel(getInterval(move, 1)) + '</span>' +
                '</button>' +
                '<button class="grade-btn grade-btn--hard" data-grade="2">' +
                '<span class="grade-btn-label">Hard</span>' +
                '<span class="grade-btn-interval">' + FSRS.intervalLabel(getInterval(move, 2)) + '</span>' +
                '</button>' +
                '<button class="grade-btn grade-btn--good" data-grade="3">' +
                '<span class="grade-btn-label">Good</span>' +
                '<span class="grade-btn-interval">' + FSRS.intervalLabel(getInterval(move, 3)) + '</span>' +
                '</button>' +
                '<button class="grade-btn grade-btn--easy" data-grade="4">' +
                '<span class="grade-btn-label">Easy</span>' +
                '<span class="grade-btn-interval">' + FSRS.intervalLabel(getInterval(move, 4)) + '</span>' +
                '</button>' +
                '</div>' +
                '</div>' +
                '<button class="btn btn--ghost btn--block" id="show-answer" style="margin-top:var(--space-4)">Show Answer</button>' +
                '<div style="text-align:center;color:var(--color-text-muted);font-size:var(--text-sm);margin-top:var(--space-3)">' +
                (currentIndex + 1) + ' of ' + dueMoves.length +
                '</div>'
            );

            var self = this;

            // Show answer
            $content.on('click', '#show-answer', function () {
                $('#answer-section').prop('hidden', false);
                $(this).prop('hidden', true);
                showAnswer = true;
            });

            // Grade
            $content.on('click', '.grade-btn', function () {
                var grade = parseInt($(this).data('grade'));
                self.submitGrade(move, grade);
            });

            // Keyboard shortcuts
            $(document).on('review:keydown', function (e) {
                if (e.key === ' ' || e.key === 'Enter') {
                    e.preventDefault();
                    if (!showAnswer) {
                        $('#show-answer').trigger('click');
                    }
                } else if (showAnswer && ['1', '2', '3', '4'].includes(e.key)) {
                    $('.grade-btn[data-grade="' + e.key + '"]').trigger('click');
                }
            });
        },

        submitGrade: function (move, grade) {
            var self = this;

            API.post('review', { action: 'grade', move_id: move.id, grade: grade }).then(function (result) {
                currentIndex++;
                self.showCard($('#content'));
            }).catch(function (err) {
                Toast.show(err.message || 'Failed to submit grade', 'error');
            });
        },

        showCompletion: function ($content) {
            var total = dueMoves.length;
            $content.html(
                '<div class="empty-state">' +
                '<div class="empty-state-icon">✓</div>' +
                '<div class="empty-state-title">Session Complete!</div>' +
                '<div class="empty-state-text">You reviewed ' + total + ' moves. Great work!</div>' +
                '<button class="btn btn--primary" id="done-btn" style="margin-top:var(--space-6)">Done</button>' +
                '</div>'
            );

            $content.on('click', '#done-btn', function () {
                window.location.hash = '#/arsenal';
            });
        },
    };

    /**
     * Compute what the interval WOULD be for a given grade (for button labels).
     */
    function getInterval(move, grade) {
        var state = {
            stability: move.stability || 0,
            difficulty: move.difficulty || 0,
            scheduled_days: move.scheduled_days || 0,
            elapsed_days: move.elapsed_days || 0,
            state: move.state !== undefined ? move.state : FSRS.STATE_NEW,
            last_review: move.last_review,
        };
        var result = FSRS.review(state, grade, new Date().toISOString());
        return result.scheduled_days;
    }

    function escapeHTML(str) {
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str || ''));
        return div.innerHTML;
    }
})();

Screens.register('review', ReviewScreen);
