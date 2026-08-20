/**
 * Breakdex — Flow Screen
 *
 * SVG-based move-to-move transition graph.
 *
 * @package Breakdex */

var FlowScreen = (function () {

    return {
        mount: function ($content, params) {
            $content.html(
                '<div class="section">' +
                '<div class="section-title">Move Flow</div>' +
                '<svg id="flow-graph" viewBox="0 0 400 400" style="width:100%;height:60vh;background:var(--color-surface);border-radius:var(--radius-lg);"></svg>' +
                '</div>' +
                '<p style="text-align:center;color:var(--color-text-muted);font-size:var(--text-sm);margin-top:var(--space-4)">' +
                'Tap a node to focus. Connect moves to see your flow.' +
                '</p>'
            );

            this.loadGraph();
        },

        unmount: function () {},

        loadGraph: function () {
            API.get('moves', { action: 'list', limit: 50 }).then(function (data) {
                renderGraph(data.moves || []);
            }).catch(function () {
                $('#flow-graph').html('');
            });
        },
    };

    function renderGraph(moves) {
        var svg = document.getElementById('flow-graph');
        if (!svg) return;

        var ns = 'http://www.w3.org/2000/svg';
        var w = 400, h = 400, r = 20;

        // Simple circular layout
        var cx = w / 2, cy = h / 2, radius = 140;

        // Draw edges (placeholder — would come from transitions table)
        // Draw nodes
        moves.forEach(function (move, i) {
            var angle = (i / moves.length) * Math.PI * 2 - Math.PI / 2;
            var x = cx + Math.cos(angle) * radius;
            var y = cy + Math.sin(angle) * radius;

            // Circle
            var circle = document.createElementNS(ns, 'circle');
            circle.setAttribute('cx', x);
            circle.setAttribute('cy', y);
            circle.setAttribute('r', r);
            circle.setAttribute('fill', 'var(--color-surface-3)');
            circle.setAttribute('stroke', 'var(--color-border)');
            circle.setAttribute('stroke-width', '2');
            circle.style.cursor = 'pointer';
            circle.addEventListener('click', function () {
                window.location.hash = '#/move/' + move.id;
            });
            svg.appendChild(circle);

            // Label
            var text = document.createElementNS(ns, 'text');
            text.setAttribute('x', x);
            text.setAttribute('y', y + 4);
            text.setAttribute('text-anchor', 'middle');
            text.setAttribute('fill', 'var(--color-text)');
            text.setAttribute('font-size', '10');
            text.textContent = move.name.length > 8 ? move.name.substring(0, 7) + '…' : move.name;
            svg.appendChild(text);
        });

        if (moves.length === 0) {
            var empty = document.createElementNS(ns, 'text');
            empty.setAttribute('x', cx);
            empty.setAttribute('y', cy);
            empty.setAttribute('text-anchor', 'middle');
            empty.setAttribute('fill', 'var(--color-text-muted)');
            empty.setAttribute('font-size', '14');
            empty.textContent = 'Add moves to see your flow';
            svg.appendChild(empty);
        }
    }
})();

Screens.register('flow', FlowScreen);
