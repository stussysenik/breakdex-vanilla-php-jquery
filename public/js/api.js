/**
 * Breakdex — API Client
 *
 * Centralized $.ajax wrapper with error handling and offline awareness.
 *
 * @package Breakdex */

var API = (function () {

    /**
     * Make a GET request.
     *
     * @param {string} route  API route (e.g. 'moves').
     * @param {object} params Query parameters.
     * @return {jQuery.Deferred} Promise-like. */
    function get(route, params) {
        return $.ajax({
            url: 'index.php?route=' + route + '&' + $.param(params || {}),
            method: 'GET',
            dataType: 'json',
        }).then(handleResponse);
    }

    /**
     * Make a POST request.
     *
     * @param {string} route API route.
     * @param {object} data Body data.
     * @return {jQuery.Deferred} Promise-like. */
    function post(route, data) {
        return $.ajax({
            url: 'index.php?route=' + route,
            method: 'POST',
            data: data,
            processData: true,
            contentType: 'application/x-www-form-urlencoded',
        }).then(handleResponse);
    }

    /**
     * Make a POST with FormData (for file uploads).
     *
     * @param {string} route  API route.
     * @param {object} formData FormData instance.
     * @return {jQuery.Deferred} Promise-like. */
    function upload(route, formData) {
        return $.ajax({
            url: 'index.php?route=' + route + '&action=create',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            xhr: function () {
                var xhr = new window.XMLHttpRequest();
                xhr.upload.addEventListener('progress', function (e) {
                    if (e.lengthComputable) {
                        var pct = Math.round((e.loaded / e.total) * 100);
                        $(document).trigger('upload:progress', [pct]);
                    }
                });
                return xhr;
            },
        }).then(handleResponse);
    }

    /**
     * Handle the standard API envelope.
     *
     * @param {object} res Response with {ok, data, error}.
     * @return {object} The data field on success.
     * @throws {object} The error field on failure. */
    function handleResponse(res) {
        if (res && res.ok) {
            return res.data;
        }
        var err = (res && res.error) || { code: 'UNKNOWN', message: 'Unknown error' };
        throw err;
    }

    return { get: get, post: post, upload: upload };
})();
