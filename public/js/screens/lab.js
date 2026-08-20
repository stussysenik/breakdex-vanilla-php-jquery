/**
 * Breakdex — Lab Screen
 *
 * Project-based training organization and quicklog.
 *
 * @package Breakdex */

var LabScreen = (function () {

    return {
        mount: function ($content, params) {
            $content.html(
                '<div class="section">' +
                '<div class="section-title">Quicklog</div>' +
                '<button class="btn btn--primary btn--block" id="quicklog-btn">Practiced Today ✓</button>' +
                '<p style="text-align:center;color:var(--color-text-muted);font-size:var(--text-sm);margin-top:var(--space-3)" id="quicklog-status"></p>' +
                '</div>' +
                '<div class="section">' +
                '<div class="section-title">Aura</div>' +
                '<div style="text-align:center;padding:var(--space-8)">' +
                '<div style="font-size:48px;margin-bottom:var(--space-2)">◐</div>' +
                '<div style="color:var(--color-text-muted)" id="aura-text">Start practicing to build your aura</div>' +
                '</div>' +
                '</div>'
            );

            this.checkQuicklog();
        },

        unmount: function () {},

        checkQuicklog: function () {
            var today = new Date().toISOString().split('T')[0];
            var lastQuicklog = localStorage.getItem('quicklog_' + today);
            if (lastQuicklog) {
                $('#quicklog-btn').prop('disabled', true).text('Already Logged Today ✓');
                $('#quicklog-status').text('Keep the streak going!');
            } else {
                var self = this;
                $('#quicklog-btn').on('click', function () {
                    localStorage.setItem('quicklog_' + today, '1');
                    $(this).prop('disabled', true).text('Logged! ✓');
                    $('#quicklog-status').text('Great work. See you tomorrow!');
                    Toast.show('Practice logged!', 'success');
                });
            }
        },
    };
})();

Screens.register('lab', LabScreen);
