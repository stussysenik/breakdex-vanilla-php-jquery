/**
 * Breakdex — Settings Screen
 *
 * Theme, categories, sync, data export.
 *
 * @package Breakdex */

var SettingsScreen = (function () {

    return {
        mount: function ($content, params) {
            var theme = localStorage.getItem('theme') || 'dark';

            $content.html(
                '<div class="section">' +
                '<div class="section-title">Appearance</div>' +
                '<div class="settings-list">' +
                '<div class="settings-item">' +
                '<span class="settings-item-label">Dark Mode</span>' +
                '<div class="toggle ' + (theme === 'dark' ? 'active' : '') + '" id="theme-toggle"></div>' +
                '</div>' +
                '</div>' +
                '</div>' +
                '<div class="section">' +
                '<div class="section-title">Data</div>' +
                '<div class="settings-list">' +
                '<div class="settings-item" id="export-btn">' +
                '<span class="settings-item-label">Export Data</span>' +
                '<span class="settings-item-value">→</span>' +
                '</div>' +
                '<div class="settings-item" id="clear-btn">' +
                '<span class="settings-item-label" style="color:var(--color-grade-again)">Clear All Data</span>' +
                '</div>' +
                '</div>' +
                '</div>' +
                '<div class="section">' +
                '<div class="section-title">About</div>' +
                '<div class="settings-list">' +
                '<div class="settings-item">' +
                '<span class="settings-item-label">Version</span>' +
                '<span class="settings-item-value">0.1.0</span>' +
                '</div>' +
                '<div class="settings-item">' +
                '<span class="settings-item-label">Stack</span>' +
                '<span class="settings-item-value">PHP + jQuery</span>' +
                '</div>' +
                '</div>' +
                '</div>'
            );

            // Theme toggle
            $content.on('click', '#theme-toggle', function () {
                $(this).toggleClass('active');
                var newTheme = $(this).hasClass('active') ? 'dark' : 'light';
                localStorage.setItem('theme', newTheme);
                document.documentElement.setAttribute('data-theme', newTheme);
            });

            // Export
            $content.on('click', '#export-btn', function () {
                API.get('moves', { action: 'list', limit: 9999 }).then(function (data) {
                    var blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
                    var url = URL.createObjectURL(blob);
                    var a = document.createElement('a');
                    a.href = url;
                    a.download = 'breakdex-export-' + new Date().toISOString().split('T')[0] + '.json';
                    a.click();
                    URL.revokeObjectURL(url);
                    Toast.show('Data exported!', 'success');
                }).catch(function (err) {
                    Toast.show(err.message || 'Export failed', 'error');
                });
            });

            // Clear all data
            $content.on('click', '#clear-btn', function () {
                if (confirm('Delete ALL moves, combos, and review data? This cannot be undone.')) {
                    // Simple approach: delete each move
                    API.get('moves', { action: 'list', limit: 9999 }).then(function (data) {
                        var moves = data.moves || [];
                        var done = 0;
                        moves.forEach(function (move) {
                            API.post('moves', { action: 'delete', id: move.id }).then(function () {
                                done++;
                                if (done === moves.length) {
                                    Toast.show('All data cleared', 'success');
                                    window.location.hash = '#/arsenal';
                                }
                            });
                        });
                        if (moves.length === 0) {
                            Toast.show('No data to clear', 'success');
                        }
                    });
                }
            });
        },

        unmount: function () {},
    };
})();

Screens.register('settings', SettingsScreen);
