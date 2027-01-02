(function () {
    // 1. Deferred Google Tag Manager loader
    var gtmMeta = document.querySelector('meta[name="gtm-id"]');
    var gtmId = gtmMeta ? gtmMeta.getAttribute('content') : '';

    if (gtmId) {
        window.dataLayer = window.dataLayer || [];
        var gtmLoaded = false;

        function loadGtm() {
            if (gtmLoaded) return;
            gtmLoaded = true;
            window.dataLayer.push({ 'gtm.start': new Date().getTime(), event: 'gtm.js' });
            var firstScript = document.getElementsByTagName('script')[0];
            var gtmScript = document.createElement('script');
            gtmScript.async = true;
            gtmScript.src = 'https://www.googletagmanager.com/gtm.js?id=' + encodeURIComponent(gtmId);
            if (firstScript && firstScript.parentNode) {
                firstScript.parentNode.insertBefore(gtmScript, firstScript);
            } else {
                document.head.appendChild(gtmScript);
            }
        }

        var isGtmPreview =
            window.location.search.indexOf('gtm_debug=') !== -1 ||
            (typeof window.name === 'string' && window.name.indexOf('gtm_debug') !== -1) ||
            (document.referrer && document.referrer.indexOf('tagassistant.google.com') !== -1);

        if (isGtmPreview) {
            loadGtm();
        } else {
            var gtmEvents = ['scroll', 'touchstart', 'mousemove', 'keydown'];
            function triggerGtm() {
                loadGtm();
                for (var i = 0; i < gtmEvents.length; i++) {
                    window.removeEventListener(gtmEvents[i], triggerGtm);
                }
            }
            for (var i = 0; i < gtmEvents.length; i++) {
                window.addEventListener(gtmEvents[i], triggerGtm, { passive: true });
            }
            window.addEventListener('load', function () {
                window.setTimeout(loadGtm, 2500);
            });
        }
    }

    // 2. Navbar / Sidebar toggle
    document.addEventListener('DOMContentLoaded', function () {
        var sidebarToggle = document.getElementById('sidebarToggle');
        var sidebar = document.getElementById('sidebarMenu');
        var overlay = document.getElementById('sidebarOverlay');
        var base = sidebarToggle ? (sidebarToggle.getAttribute('data-base') || '') : '';

        function closeSidebar() {
            if (sidebar) sidebar.classList.remove('show');
            if (overlay) overlay.classList.remove('show');
        }

        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', function () {
                if (sidebar) {
                    sidebar.classList.toggle('show');
                    if (overlay) overlay.classList.toggle('show');
                } else {
                    window.location.href = base + '/dashboard';
                }
            });
        }

        if (overlay) {
            overlay.addEventListener('click', closeSidebar);
        }

        document.addEventListener('click', function (e) {
            if (window.innerWidth < 768 && sidebar && sidebarToggle) {
                if (!sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
                    closeSidebar();
                }
            }
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth >= 768) {
                closeSidebar();
            }
        });
    });
})();