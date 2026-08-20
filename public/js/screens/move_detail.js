/**
 * Breakdex — Move Detail Screen
 *
 * Full video playback, metadata, notes, edit/delete.
 *
 * @package Breakdex */

var MoveDetailScreen = (function () {

    var moveId = null;

    return {
        mount: function ($content, params) {
            moveId = params.id;
            if (!moveId) {
                $content.html('<div class="empty-state"><div class="empty-state-text">No move specified</div></div>');
                return;
            }

            $content.html(
                '<div class="loading">' +
                '<div class="loading-spinner"></div>' +
                '<p>Loading move...</p>' +
                '</div>'
            );

            this.loadMove();
        },

        unmount: function () {
            $(document).off('move-detail:edit');
        },

        loadMove: function () {
            var self = this;
            API.get('moves', { action: 'get', id: moveId }).then(function (move) {
                self.render(move);
            }).catch(function (err) {
                $('#content').html(
                    '<div class="empty-state">' +
                    '<div class="empty-state-icon">?</div>' +
                    '<div class="empty-state-title">Move not found</div>' +
                    '<div class="empty-state-text">' + (err.message || 'Could not load move') + '</div>' +
                    '</div>'
                );
            });
        },

        render: function (move) {
            // Update header
            $('#header-title').text(move.name);
            $('#header-back')
                .prop('hidden', false)
                .off('click')
                .on('click', function () {
                    window.location.hash = '#/arsenal';
                });
            $('#header-primary')
                .text('Edit')
                .prop('hidden', false)
                .off('click')
                .on('click', function () {
                    showEditModal(move);
                });

            var html = '';

            // Video player
            html += '<div class="section">';
            if (move.video_path) {
                html += '<div class="video-player">' +
                    '<video src="' + move.video_path + '" controls playsinline></video>' +
                    '</div>';
            } else {
                html += '<div class="empty-state" style="padding:var(--space-8)">' +
                    '<div class="empty-state-text">No video</div>' +
                    '</div>';
            }
            html += '</div>';

            // Metadata
            html += '<div class="section">' +
                '<div class="section-title">Info</div>' +
                '<div class="settings-list">';

            if (move.category) {
                html += '<div class="settings-item">' +
                    '<span class="settings-item-label">Category</span>' +
                    '<span class="settings-item-value">' + move.category + '</span>' +
                    '</div>';
            }

            if (move.video_width && move.video_height) {
                html += '<div class="settings-item">' +
                    '<span class="settings-item-label">Resolution</span>' +
                    '<span class="settings-item-value">' + move.video_width + ' × ' + move.video_height + '</span>' +
                    '</div>';
            }

            if (move.video_fps) {
                html += '<div class="settings-item">' +
                    '<span class="settings-item-label">Frame Rate</span>' +
                    '<span class="settings-item-value">' + move.video_fps + ' fps</span>' +
                    '</div>';
            }

            if (move.video_duration) {
                html += '<div class="settings-item">' +
                    '<span class="settings-item-label">Duration</span>' +
                    '<span class="settings-item-value">' + Math.round(move.video_duration) + 's</span>' +
                    '</div>';
            }

            if (move.video_codec) {
                html += '<div class="settings-item">' +
                    '<span class="settings-item-label">Codec</span>' +
                    '<span class="settings-item-value">' + move.video_codec + '</span>' +
                    '</div>';
            }

            html += '</div></div>';

            // Notes
            html += '<div class="section">' +
                '<div class="section-title">Notes</div>' +
                '<textarea class="form-textarea" id="move-notes-input" placeholder="Add notes...">' +
                (move.notes || '') +
                '</textarea>' +
                '<button class="btn btn--ghost btn--block" id="save-notes" style="margin-top:var(--space-2)">Save Notes</button>' +
                '</div>';

            // Transitions
            if (move.transitions && move.transitions.length > 0) {
                html += '<div class="section">' +
                    '<div class="section-title">Transitions To</div>' +
                    '<div class="settings-list">';

                move.transitions.forEach(function (t) {
                    html += '<div class="settings-item" data-move-id="' + t.to_move + '">' +
                        '<span class="settings-item-label">' + (t.to_name || t.to_move) + '</span>' +
                        '<span class="settings-item-value">→</span>' +
                        '</div>';
                });

                html += '</div></div>';
            }

            // Danger zone
            html += '<div class="section">' +
                '<button class="btn btn--danger btn--block" id="delete-move">Delete Move</button>' +
                '</div>';

            $('#content').html(html);

            // Notes save
            var self = this;
            var saveTimer = null;
            $('#move-notes-input').on('input', function () {
                clearTimeout(saveTimer);
                saveTimer = setTimeout(function () {
                    API.post('moves', {
                        action: 'update',
                        id: moveId,
                        notes: $('#move-notes-input').val(),
                    }).then(function () {
                        $('#save-notes').text('Saved ✓');
                        setTimeout(function () {
                            $('#save-notes').text('Save Notes');
                        }, 1500);
                    });
                }, 800);
            });

            $('#save-notes').on('click', function () {
                API.post('moves', {
                    action: 'update',
                    id: moveId,
                    notes: $('#move-notes-input').val(),
                }).then(function () {
                    Toast.show('Notes saved', 'success');
                });
            });

            // Click transition
            $('#content').on('click', '.settings-item[data-move-id]', function () {
                var id = $(this).data('move-id');
                window.location.hash = '#/move/' + id;
            });

            // Delete
            $('#content').on('click', '#delete-move', function () {
                if (confirm('Delete this move? This cannot be undone.')) {
                    API.post('moves', { action: 'delete', id: moveId }).then(function () {
                        Toast.show('Move deleted', 'success');
                        setTimeout(function () {
                            window.location.hash = '#/arsenal';
                        }, 500);
                    }).catch(function (err) {
                        Toast.show(err.message || 'Delete failed', 'error');
                    });
                }
            });
        },
    };

    function showEditModal(move) {
        var $modal = $(
            '<div class="modal-overlay" id="edit-modal">' +
            '<div class="modal">' +
            '<div class="modal-header">' +
            '<span class="modal-title">Edit Move</span>' +
            '<button class="modal-close" id="close-edit">✕</button>' +
            '</div>' +
            '<form id="edit-move-form">' +
            '<div class="form-group">' +
            '<label class="form-label">Name</label>' +
            '<input type="text" class="form-input" id="edit-name" value="' + (move.name || '') + '">' +
            '</div>' +
            '<div class="form-group">' +
            '<label class="form-label">Category</label>' +
            '<select class="form-select" id="edit-category"></select>' +
            '</div>' +
            '<button type="submit" class="btn btn--primary btn--block">Save Changes</button>' +
            '</form>' +
            '</div>' +
            '</div>'
        );

        $('body').append($modal);

        // Load categories
        API.get('categories', { action: 'list' }).then(function (data) {
            var opts = '<option value="">— Select —</option>';
            data.categories.forEach(function (cat) {
                opts += '<option value="' + cat.name + '"' + (cat.name === move.category ? ' selected' : '') + '>' + cat.name + '</option>';
            });
            $('#edit-category').html(opts);
        });

        // Close
        $modal.on('click', '#close-edit, .modal-overlay', function (e) {
            if (e.target === this || $(e.target).is('#close-edit')) {
                $modal.remove();
            }
        });

        // Submit
        $modal.on('submit', '#edit-move-form', function (e) {
            e.preventDefault();
            API.post('moves', {
                action: 'update',
                id: moveId,
                name: $('#edit-name').val().trim(),
                category: $('#edit-category').val(),
            }).then(function () {
                $modal.remove();
                Toast.show('Move updated', 'success');
                // Reload
                API.get('moves', { action: 'get', id: moveId }).then(function (m) {
                    // Re-render would go here
                    window.location.hash = '#/move/' + moveId;
                });
            }).catch(function (err) {
                Toast.show(err.message || 'Update failed', 'error');
            });
        });
    }
})();

Screens.register('move_detail', MoveDetailScreen);
