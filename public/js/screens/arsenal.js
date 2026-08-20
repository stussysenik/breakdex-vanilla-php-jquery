/**
 * Breakdex — Arsenal Screen
 *
 * Browse, search, filter, add, and view moves.
 *
 * @package Breakdex */

var ArsenalScreen = (function () {

    var searchTimer = null;
    var currentSearch = '';
    var currentCategory = '';

    return {
        mount: function ($content, params) {
            currentSearch = '';
            currentCategory = '';

            $content.html(
                '<div class="search-bar">' +
                '<input type="search" class="search-input" placeholder="Search moves..." id="search-input">' +
                '</div>' +
                '<div class="chips" id="category-chips"></div>' +
                '<div class="move-grid" id="move-grid"></div>' +
                '</div>'
            );

            this.loadCategories();
            this.loadMoves();

            // Search handler (debounced)
            $content.on('input', '#search-input', function () {
                var val = $(this).val().trim();
                clearTimeout(searchTimer);
                searchTimer = setTimeout(function () {
                    currentSearch = val;
                    loadMovesHTML();
                }, 300);
            });

            // Category chip click
            $content.on('click', '.chip', function () {
                var cat = $(this).data('category');
                currentCategory = (currentCategory === cat) ? '' : cat;
                $('.chip').removeClass('active');
                if (currentCategory) {
                    $('.chip[data-category="' + currentCategory + '"]').addClass('active');
                }
                loadMovesHTML();
            });

            // Move card click
            $content.on('click', '.move-card', function () {
                var id = $(this).data('id');
                window.location.hash = '#/move/' + id;
            });

            // Add button (from header)
            $(document).on('arsenal:add', function () {
                showAddModal();
            });
        },

        unmount: function () {
            $(document).off('arsenal:add');
            clearTimeout(searchTimer);
        },

        loadCategories: function () {
            API.get('categories', { action: 'list' }).then(function (data) {
                var html = '<button class="chip active" data-category="">All</button>';
                data.categories.forEach(function (cat) {
                    html += '<button class="chip" data-category="' + cat.name + '">' + cat.name + '</button>';
                });
                $('#category-chips').html(html);
            }).catch(function () {
                // Silently fail — categories are optional
            });
        },

        loadMoves: function () {
            loadMovesHTML();
        },
    };

    /**
     * Fetch and render moves based on current search/filter.
     */
    function loadMovesHTML() {
        var params = { action: 'list' };
        if (currentSearch) params.search = currentSearch;
        if (currentCategory) params.category = currentCategory;

        API.get('moves', params).then(function (data) {
            renderMoves(data.moves);
        }).catch(function (err) {
            $('#move-grid').html(
                '<div class="empty-state">' +
                '<div class="empty-state-text">Error loading moves: ' + (err.message || 'Unknown') + '</div>' +
                '</div>'
            );
        });
    }

    /**
     * Render move cards into the grid.
     */
    function renderMoves(moves) {
        var $grid = $('#move-grid');

        if (!moves || moves.length === 0) {
            $grid.html(
                '<div class="empty-state" style="grid-column: 1/-1;">' +
                '<div class="empty-state-icon">▦</div>' +
                '<div class="empty-state-title">No moves yet</div>' +
                '<div class="empty-state-text">Tap + to add your first move</div>' +
                '</div>'
            );
            return;
        }

        var html = '';
        moves.forEach(function (move) {
            html += '<div class="move-card" data-id="' + move.id + '">' +
                '<div class="move-card-thumb">';

            if (move.video_path) {
                html += '<video src="' + move.video_path + '" muted preload="metadata"></video>';
            } else {
                html += '<div style="display:flex;align-items:center;justify-content:center;height:100%;color:var(--color-text-dim);">No video</div>';
            }

            html += '</div>';

            if (move.category) {
                html += '<span class="move-card-category">' + move.category + '</span>';
            }

            if (move.state !== undefined && move.state !== FSRS.STATE_NEW) {
                var due = (move.scheduled_days || 0) <= (move.elapsed_days || 0);
                if (due) {
                    html += '<span class="move-card-badge">!</span>';
                }
            }

            html += '<span class="move-card-name">' + escapeHTML(move.name) + '</span>' +
                '</div>';
        });

        $grid.html(html);
    }

    /**
     * Show the add move modal.
     */
    function showAddModal() {
        var $modal = $(
            '<div class="modal-overlay" id="add-modal">' +
            '<div class="modal">' +
            '<div class="modal-header">' +
            '<span class="modal-title">Add Move</span>' +
            '<button class="modal-close" id="close-modal">✕</button>' +
            '</div>' +
            '<form id="add-move-form">' +
            '<div class="form-group">' +
            '<label class="form-label">Video</label>' +
            '<label class="file-upload" id="file-upload-label">' +
            '<span>Tap to select a video</span>' +
            '<input type="file" accept="video/*" capture="camera" id="video-input">' +
            '</label>' +
            '<div class="progress-bar" id="upload-progress" hidden>' +
            '<div class="progress-bar-fill" id="progress-fill" style="width:0%"></div>' +
            '</div>' +
            '</div>' +
            '<div class="form-group">' +
            '<label class="form-label">Name</label>' +
            '<input type="text" class="form-input" id="move-name" placeholder="e.g. Windmill" required>' +
            '</div>' +
            '<div class="form-group">' +
            '<label class="form-label">Category</label>' +
            '<select class="form-select" id="move-category"></select>' +
            '</div>' +
            '<div class="form-group">' +
            '<label class="form-label">Notes (optional)</label>' +
            '<textarea class="form-textarea" id="move-notes" placeholder="Any notes..."></textarea>' +
            '</div>' +
            '<button type="submit" class="btn btn--primary btn--block" id="save-move">Save Move</button>' +
            '</form>' +
            '</div>' +
            '</div>'
        );

        $('body').append($modal);

        // Load categories into select
        API.get('categories', { action: 'list' }).then(function (data) {
            var opts = '<option value="">— Select category —</option>';
            data.categories.forEach(function (cat) {
                opts += '<option value="' + cat.name + '">' + cat.name + '</option>';
            });
            $('#move-category').html(opts);
        });

        // Close modal
        $modal.on('click', '#close-modal, .modal-overlay', function (e) {
            if (e.target === this || $(e.target).is('#close-modal')) {
                $modal.remove();
            }
        });

        // File selected
        $modal.on('change', '#video-input', function () {
            var file = this.files[0];
            if (file) {
                $('#file-upload-label span').text(file.name);
            }
        });

        // Upload progress
        $(document).on('upload:progress', function (e, pct) {
            $('#upload-progress').prop('hidden', false);
            $('#progress-fill').css('width', pct + '%');
        });

        // Submit
        $modal.on('submit', '#add-move-form', function (e) {
            e.preventDefault();

            var $form = $(this);
            var $btn = $('#save-move');
            $btn.prop('disabled', true).text('Saving...');

            var formData = new FormData();
            var file = $('#video-input')[0].files[0];
            if (file) formData.append('video', file);
            formData.append('name', $('#move-name').val().trim());
            formData.append('category', $('#move-category').val());
            formData.append('notes', $('#move-notes').val().trim());

            API.upload('moves', formData).then(function (move) {
                $modal.remove();
                $(document).off('upload:progress');
                loadMovesHTML();
                Toast.show('Move added!', 'success');
            }).catch(function (err) {
                $btn.prop('disabled', false).text('Save Move');
                Toast.show(err.message || 'Failed to add move', 'error');
            });
        });
    }

    /**
     * Escape HTML entities.
     */
    function escapeHTML(str) {
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }
})();

// Register
Screens.register('arsenal', ArsenalScreen);
