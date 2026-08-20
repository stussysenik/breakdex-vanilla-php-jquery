/**
 * Breakdex — Screen Registry
 *
 * Manages screen modules with mount/unmount lifecycle.
 *
 * @package Breakdex */

var Screens = (function () {

    /** Registered screens. */
    var screens = {};

    /** Currently mounted screen name. */
    var current = null;

    /**
     * Register a screen module.
     *
     * @param {string} name   Route name (e.g. 'arsenal').
     * @param {object} module {mount, unmount}. */
    function register(name, module) {
        screens[name] = module;
    }

    /**
     * Mount a screen by name.
     *
     * @param {string} name   Screen name.
     * @param {object} params Route parameters. */
    function mount(name, params) {
        // Unmount current
        if (current && screens[current] && screens[current].unmount) {
            screens[current].unmount();
        }

        var screen = screens[name];
        if (!screen) {
            showNotFound();
            return;
        }

        current = name;
        updateNav(name);
        updateHeader(name);

        if (screen.mount) {
            screen.mount($('#content'), params || {});
        }
    }

    /**
     * Get the current screen name.
     *
     * @return {string} Name. */
    function currentName() {
        return current;
    }

    /**
     * Update nav active state.
     */
    function updateNav(name) {
        $('.nav-item').removeClass('active');
        $('.nav-item[data-route="' + name + '"]').addClass('active');
    }

    /**
     * Update header title and actions based on screen.
     */
    function updateHeader(name) {
        var titles = {
            arsenal: 'Arsenal',
            review: 'Review',
            flow: 'Flow',
            stats: 'Stats',
            lab: 'Lab',
            battle: 'Battle',
            settings: 'Settings',
        };

        $('#header-title').text(titles[name] || 'Breakdex');

        // Reset header actions
        $('#header-back').prop('hidden', true);
        $('#header-primary').text('').off('click');

        // Screen-specific headers
        if (name === 'arsenal') {
            $('#header-primary')
                .text('+')
                .prop('hidden', false)
                .on('click', function () {
                    $(document).trigger('arsenal:add');
                });
        }
    }

    /**
     * Show a 404-like empty state for unknown screens.
     */
    function showNotFound() {
        current = null;
        $('#content').html(
            '<div class="empty-state">' +
            '<div class="empty-state-icon">?</div>' +
            '<div class="empty-state-title">Screen not found</div>' +
            '<div class="empty-state-text">This screen doesn\'t exist yet.</div>' +
            '</div>'
        );
    }

    return { register: register, mount: mount, current: currentName };
})();
