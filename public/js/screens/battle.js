/**
 * Breakdex — Battle Screen
 *
 * Head-to-head move comparison.
 *
 * @package Breakdex */

var BattleScreen = (function () {

    var moves = [];

    return {
        mount: function ($content, params) {
            $content.html(
                '<div class="loading">' +
                '<div class="loading-spinner"></div>' +
                '<p>Loading battle...</p>' +
                '</div>'
            );

            this.loadMoves();
        },

        unmount: function () {},

        loadMoves: function () {
            var self = this;
            API.get('moves', { action: 'list', limit: 50 }).then(function (data) {
                moves = data.moves || [];
                if (moves.length < 2) {
                    $('#content').html(
                        '<div class="empty-state">' +
                        '<div class="empty-state-icon">⚔</div>' +
                        '<div class="empty-state-title">Need More Moves</div>' +
                        '<div class="empty-state-text">Add at least 2 moves to battle them.</div>' +
                        '</div>'
                    );
                } else {
                    self.showMatchup();
                }
            });
        },

        showMatchup: function () {
            var pick = function () { return moves[Math.floor(Math.random() * moves.length)]; };
            var a = pick();
            var b = pick();
            while (b.id === a.id) b = pick();

            $('#content').html(
                '<div style="text-align:center;margin-bottom:var(--space-4)">' +
                '<span style="color:var(--color-text-muted);font-size:var(--text-sm)">Tap the winner</span>' +
                '</div>' +
                '<div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-3)">' +
                '<div class="move-card" data-id="' + a.id + '" data-side="left">' +
                '<div class="move-card-thumb"><video src="' + (a.video_path || '') + '" muted autoplay loop playsinline></video></div>' +
                '<span class="move-card-name">' + escapeHTML(a.name) + '</span>' +
                '</div>' +
                '<div class="move-card" data-id="' + b.id + '" data-side="right">' +
                '<div class="move-card-thumb"><video src="' + (b.video_path || '') + '" muted autoplay loop playsinline></video></div>' +
                '<span class="move-card-name">' + escapeHTML(b.name) + '</span>' +
                '</div>' +
                '</div>' +
                '<button class="btn btn--ghost btn--block" id="next-matchup" style="margin-top:var(--space-4)">Next Matchup</button>'
            );

            var self = this;
            $('#content').on('click', '.move-card', function () {
                var name = $(this).find('.move-card-name').text();
                Toast.show(name + ' wins!', 'success');
            });

            $('#content').on('click', '#next-matchup', function () {
                self.showMatchup();
            });
        },
    };

    function escapeHTML(str) {
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str || ''));
        return div.innerHTML;
    }
})();

Screens.register('battle', BattleScreen);
