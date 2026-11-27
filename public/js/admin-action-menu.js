document.addEventListener('DOMContentLoaded', function () {
    var menus = Array.from(document.querySelectorAll('.admin-action-menu'));

    function closeMenus(except) {
        menus.forEach(function (menu) {
            if (menu !== except) menu.removeAttribute('open');
        });
    }

    function positionMenu(menu) {
        var trigger = menu.querySelector('.admin-action-menu__trigger');
        var panel = menu.querySelector('.admin-action-menu__panel');
        if (!trigger || !panel) return;

        var triggerRect = trigger.getBoundingClientRect();
        var panelRect = panel.getBoundingClientRect();
        var gap = 6;
        var edge = 8;
        var left = Math.min(
            Math.max(edge, triggerRect.right - panelRect.width),
            window.innerWidth - panelRect.width - edge
        );
        var top = triggerRect.bottom + gap;

        if (top + panelRect.height > window.innerHeight - edge) {
            top = Math.max(edge, triggerRect.top - panelRect.height - gap);
        }

        panel.style.setProperty('--action-menu-left', left + 'px');
        panel.style.setProperty('--action-menu-top', top + 'px');
    }

    menus.forEach(function (menu) {
        menu.addEventListener('toggle', function () {
            if (!menu.open) return;
            closeMenus(menu);
            requestAnimationFrame(function () { positionMenu(menu); });
        });
    });

    document.addEventListener('click', function (event) {
        if (!event.target.closest('.admin-action-menu')) closeMenus();
    });

    window.addEventListener('resize', function () { closeMenus(); });
    window.addEventListener('scroll', function () { closeMenus(); }, true);
});
