(function () {
    'use strict';

    function activateAsyncStyles() {
        var links = document.querySelectorAll('link[data-async-style]');
        var i;
        for (i = 0; i < links.length; i++) {
            links[i].setAttribute('rel', 'stylesheet');
            links[i].removeAttribute('data-async-style');
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', activateAsyncStyles);
    } else {
        activateAsyncStyles();
    }
})();
