(function () {
    'use strict';

    // Menu hamburguer (mobile)
    var toggle = document.getElementById('menu-toggle');
    var nav = document.getElementById('nav-links');
    if (toggle && nav) {
        toggle.addEventListener('click', function () {
            nav.classList.toggle('open');
        });
    }

    // Voltar ao topo
    var backToTop = document.getElementById('back-to-top');
    if (backToTop) {
        window.addEventListener('scroll', function () {
            backToTop.classList.toggle('visible', window.scrollY > 400);
        });
        backToTop.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    // Popup de ofertas
    var popup = document.getElementById('site-popup');
    if (popup) {
        var id = popup.dataset.popupId;
        var delay = parseInt(popup.dataset.delay, 10) || 3;
        var oncePerSession = popup.dataset.once === '1';
        var reshowHours = parseInt(popup.dataset.reshow, 10) || 24;
        var storageKey = 'popup_shown_' + id;
        var sessionKey = 'popup_session_' + id;

        var alreadyThisSession = sessionStorage.getItem(sessionKey);
        var lastShown = localStorage.getItem(storageKey);
        var shouldSkip = false;

        if (oncePerSession && alreadyThisSession) {
            shouldSkip = true;
        }
        if (lastShown && (Date.now() - parseInt(lastShown, 10)) < reshowHours * 3600 * 1000) {
            shouldSkip = true;
        }

        if (!shouldSkip) {
            setTimeout(function () {
                popup.classList.add('show');
                sessionStorage.setItem(sessionKey, '1');
                localStorage.setItem(storageKey, String(Date.now()));
            }, delay * 1000);
        }

        var closeBtn = document.getElementById('popup-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', function () { popup.classList.remove('show'); });
        }
        popup.addEventListener('click', function (event) {
            if (event.target === popup) {
                popup.classList.remove('show');
            }
        });
    }
})();
