/* D'RESTO admin shell interactions (adapted from Spark Admin dashboard.js).
   Sidebar mobile toggle + overlay, desktop minimize, fullscreen toggle.
   Charts/flatpickr are initialized per-page, not here. */
document.addEventListener('DOMContentLoaded', function () {
    var sidebar = document.querySelector('.sidebar-wrapper');
    var toggleBtn = document.querySelector('.sidebar-toggle-btn');
    var overlay = document.createElement('div');
    overlay.className = 'sidebar-overlay';
    document.body.appendChild(overlay);

    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show', sidebar.classList.contains('show'));
        });
        overlay.addEventListener('click', function () {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        });
    }

    var desktopToggleBtn = document.querySelector('#desktop-sidebar-toggle');
    if (desktopToggleBtn) {
        desktopToggleBtn.addEventListener('click', function () {
            document.body.classList.toggle('sidebar-minimized');
            var icon = desktopToggleBtn.querySelector('i');
            if (icon) {
                icon.className = document.body.classList.contains('sidebar-minimized')
                    ? 'bi bi-chevron-bar-right'
                    : 'bi bi-chevron-bar-left';
            }
            setTimeout(function () { window.dispatchEvent(new Event('resize')); }, 300);
        });
    }

    var fullscreenBtn = document.querySelector('#btn-fullscreen');
    if (fullscreenBtn) {
        var updateIcon = function (on) {
            var icon = fullscreenBtn.querySelector('i');
            if (icon) icon.className = on ? 'bi bi-fullscreen-exit' : 'bi bi-arrows-fullscreen';
        };
        fullscreenBtn.addEventListener('click', function () {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().then(function () { updateIcon(true); }).catch(function () {});
            } else {
                document.exitFullscreen().then(function () { updateIcon(false); }).catch(function () {});
            }
        });
        document.addEventListener('fullscreenchange', function () {
            updateIcon(!!document.fullscreenElement);
        });
    }
});
