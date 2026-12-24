/*
 * The page of one Oscar prediction. Everything stands on it without this script. It
 * adds 2 ways to the next call: the arrow keys and a finger. The movement between the
 * pages is in lunara-calls-change.js.
 */
(function () {
    'use strict';

    if (!window.LunaraApp) return;

    const calm = window.matchMedia('(prefers-reduced-motion: reduce)');
    const view = window.visualViewport;
    const EDGE = 24; // The browser has its own way back at the edges of a phone.
    const TURN = 56; // So far does a finger go for another call.

    /** With 2 fingers a reader makes the page larger. Then a finger and the arrow keys move the page. */
    const isNear = function () { return Boolean(view) && view.scale > 1.01; };

    function mount(root, context) {
        const stage = root.querySelector('.lunara-call-front');
        const turns = { prev: root.querySelector('.lunara-call-turns .is-prev'), next: root.querySelector('.lunara-call-turns .is-next') };

        if (!stage || !turns.next) return;

        context.on(document, 'keydown', function (event) {
            const way = { ArrowLeft: 'prev', ArrowRight: 'next' }[event.key];
            if (!way || event.repeat || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey || event.defaultPrevented || isNear()) return;
            if (event.target.closest && event.target.closest('input, textarea, select, [contenteditable], dialog, [role="dialog"], [role="menu"]')) return;
            if (document.body.matches('.lunara-search-open, .lunara-nav-open')) return;
            event.preventDefault();
            turns[way].click();
        });

        // A finger takes the words along. Up and down stays with the page (touch-action in the stylesheet).
        let start = null;
        const rest = function () {
            start = null;
            root.classList.remove('is-held');
            root.style.removeProperty('--held');
            root.style.removeProperty('--far');
        };
        // During a change a finger comes to the page itself, and not to the words.
        const isOnStage = function (event) {
            return stage.contains(event.target) || (event.target === document.documentElement && event.clientY < stage.getBoundingClientRect().bottom);
        };
        context.on(document, 'pointerdown', function (event) {
            const at = event.clientX;
            if (event.pointerType !== 'touch') return;
            if (event.isPrimary && isOnStage(event) && !isNear() && at > EDGE && at < window.innerWidth - EDGE) start = { id: event.pointerId, x: at, y: event.clientY, move: 0 };
            else rest();
        });
        context.on(document, 'pointermove', function (event) {
            if (!start || event.pointerId !== start.id) return;
            const x = event.clientX - start.x;
            if (!start.move && (Math.abs(x) < 10 || Math.abs(x) < 1.4 * Math.abs(event.clientY - start.y))) return;
            start.move = x;
            if (calm.matches) return;
            root.classList.add('is-held');
            root.style.setProperty('--held', (x * 0.5).toFixed(1) + 'px');
            root.style.setProperty('--far', Math.min(1, Math.abs(x) / window.innerWidth).toFixed(3));
        });
        context.on(document, 'pointerup', function (event) {
            if (!start || event.pointerId !== start.id) return;
            const move = start.move;
            if (Math.abs(move) < TURN) return rest();
            start = null; // The words stay where the finger left them, and the next page takes over from there.
            turns[move < 0 ? 'next' : 'prev'].click();
        });
        context.on(document, 'pointercancel', rest);
        context.on(window, 'pageshow', rest);
        context.on(stage, 'click', function (event) { // The end of a movement is not a tap on the link under it.
            if (event.isTrusted && root.classList.contains('is-held')) event.preventDefault();
        }, true);
        if (view) context.on(view, 'resize', function () { root.classList.toggle('is-near', isNear()); });

        // The picture of the next call is ready before a reader asks for it: the call before, for a reader who goes back through them.
        const ready = function () {
            const from = window.navigation && window.navigation.activation && window.navigation.activation.from;
            const screens = JSON.parse(turns[from && from.url === turns.next.href ? 'prev' : 'next'].dataset.screens || '[]');
            const fit = screens.find(function (one) { return !one.media || window.matchMedia(one.media).matches; });
            if (!fit || (navigator.connection && navigator.connection.saveData)) return;
            const picture = new Image();
            picture.sizes = fit.sizes;
            picture.srcset = fit.srcset;
        };
        const later = function () { context.timeout(ready, 900); };
        if (document.readyState === 'complete') later();
        else context.on(window, 'load', later, { once: true });
    }

    window.LunaraApp.register('oscar-calls', function (page, context) {
        const root = page.querySelector('.lunara-call');
        if (root) mount(root, context);
    });
}());
