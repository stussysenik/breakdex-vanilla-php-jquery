/**
 * Breakdex — Toast Notifications
 *
 * @package Breakdex */

var Toast = (function () {

    var timer = null;

    /**
     * Show a toast message.
     *
     * @param {string} text  Message.
     * @param {string} type  'default', 'error', 'success'.
     * @param {number} duration Ms to show. */
    function show(text, type, duration) {
        type = type || 'default';
        duration = duration || 3000;

        // Clear previous
        if (timer) clearTimeout(timer);
        $('#toast-container').empty();

        var $toast = $('<div class="toast toast--' + type + '">' + text + '</div>');
        $('#toast-container').append($toast);

        timer = setTimeout(function () {
            $toast.fadeOut(200, function () {
                $toast.remove();
            });
        }, duration);
    }

    return { show: show };
})();
