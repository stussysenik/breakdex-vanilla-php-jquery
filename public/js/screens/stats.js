/**
 * Breakdex — Stats Screen
 *
 * Aggregated statistics and retention data.
 *
 * @package Breakdex */

var StatsScreen = (function () {

    return {
        mount: function ($content, params) {
            $content.html(
                '<div class="loading">' +
                '<div class="loading-spinner"></div>' +
                '<p>Loading stats...</p>' +
                '</div>'
            );

            this.loadStats();
        },

        unmount: function () {},

        loadStats: function () {
            var self = this;
            API.get('stats', { action: 'overview' }).then(function (data) {
                self.render(data);
            }).catch(function (err) {
                $('#content').html(
                    '<div class="empty-state">' +
                    '<div class="empty-state-text">Error: ' + (err.message || 'Unknown') + '</div>' +
                    '</div>'
                );
            });
        },

        render: function (data) {
            var $content = $('#content');

            var html = '';

            // Top stats
            html += '<div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-3);margin-bottom:var(--space-6)">' +
                '<div class="stat-card">' +
                '<div class="stat-value">' + (data.total_moves || 0) + '</div>' +
                '<div class="stat-label">Total Moves</div>' +
                '</div>' +
                '<div class="stat-card">' +
                '<div class="stat-value">' + (data.total_reviews || 0) + '</div>' +
                '<div class="stat-label">Total Reviews</div>' +
                '</div>' +
                '<div class="stat-card">' +
                '<div class="stat-value">' + (data.streak || 0) + '</div>' +
                '<div class="stat-label">Day Streak</div>' +
                '</div>' +
                '<div class="stat-card">' +
                '<div class="stat-value">' + (data.by_state && data.by_state[2] || 0) + '</div>' +
                '<div class="stat-label">Learned</div>' +
                '</div>' +
                '</div>';

            // Reviews per day (bar chart)
            if (data.daily && data.daily.length > 0) {
                html += '<div class="section">' +
                    '<div class="section-title">Reviews (Last 30 Days)</div>' +
                    '<div class="bar-chart">';

                var maxCount = 1;
                data.daily.forEach(function (d) {
                    if (d.count > maxCount) maxCount = d.count;
                });

                data.daily.forEach(function (d) {
                    var pct = Math.max(2, (d.count / maxCount) * 100);
                    html += '<div class="bar-chart-bar' + (d.count > 0 ? ' bar-chart-bar--active' : '') +
                        '" style="height:' + pct + '%" title="' + d.day + ': ' + d.count + ' reviews"></div>';
                });

                html += '</div></div>';
            }

            // Grade distribution
            if (data.grades) {
                var gradeLabels = { 1: 'Again', 2: 'Hard', 3: 'Good', 4: 'Easy' };
                var gradeColors = { 1: 'var(--color-grade-again)', 2: 'var(--color-grade-hard)',
                                    3: 'var(--color-grade-good)', 4: 'var(--color-grade-easy)' };
                var total = 0;
                for (var g in data.grades) total += data.grades[g];

                html += '<div class="section">' +
                    '<div class="section-title">Response Distribution</div>' +
                    '<div style="display:flex;gap:var(--space-2);height:24px;border-radius:var(--radius-md);overflow:hidden">';

                for (var grade in data.grades) {
                    var pct = total > 0 ? (data.grades[grade] / total) * 100 : 0;
                    if (pct > 0) {
                        html += '<div style="width:' + pct + '%;background:' + gradeColors[grade] +
                            '" title="' + gradeLabels[grade] + ': ' + data.grades[grade] + '"></div>';
                    }
                }

                html += '</div>' +
                    '<div style="display:flex;gap:var(--space-4);margin-top:var(--space-2);font-size:var(--text-xs);color:var(--color-text-muted)">';

                for (var g2 in data.grades) {
                    html += '<span>' + gradeLabels[g2] + ': ' + data.grades[g2] + '</span>';
                }

                html += '</div></div>';
            }

            // Empty state
            if (!data.total_moves) {
                html = '<div class="empty-state">' +
                    '<div class="empty-state-icon">▤</div>' +
                    '<div class="empty-state-title">No stats yet</div>' +
                    '<div class="empty-state-text">Add moves and review them to see your progress.</div>' +
                    '</div>';
            }

            $content.html(html);
        },
    };
})();

Screens.register('stats', StatsScreen);
