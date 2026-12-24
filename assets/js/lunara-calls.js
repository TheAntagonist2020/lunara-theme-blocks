/*
 * The page of one Oscar prediction. Everything stands on it without this script. It
 * adds 2 ways to the next call: the arrow keys and a finger. The movement between the
 * pages is in lunara-calls-change.js.
 */
(function () {
    'use strict';

    if (!window.LunaraApp) return;

    const calm = window.matchMedia('(prefers-reduced-motion: reduce)');
    const EDGE = 24; // The browser has its own way back at the edges of a phone.
    const TURN = 56; // So far does a finger go for another call.

    function mount(root, context) {
        const stage = root.querySelector('.lunara-call-front');
        const turns = { prev: root.querySelector('.lunara-call-turns .is-prev'), next: root.querySelector('.lunara-call-turns .is-next') };

        if (!stage || !turns.next) return;

        context.on(document, 'keydown', function (event) {
            const way = { ArrowLeft: 'prev', ArrowRight: 'next' }[event.key];
            if (!way || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey || event.defaultPrevented) return;
            if (event.target.closest && event.target.closest('input, textarea, select, [contenteditable], dialog, [role="dialog"], [role="menu"]')) return;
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
        context.on(stage, 'pointerdown', function (event) {
            const at = event.clientX;
            if (event.pointerType === 'mouse') return;
            if (event.isPrimary && at > EDGE && at < window.innerWidth - EDGE) start = { id: event.pointerId, x: at, y: event.clientY, move: 0 };
            else rest();
        });
        context.on(stage, 'pointermove', function (event) {
            if (!start || event.pointerId !== start.id) return;
            const x = event.clientX - start.x;
            if (!start.move && (Math.abs(x) < 10 || Math.abs(x) < 1.4 * Math.abs(event.clientY - start.y))) return;
            start.move = x;
            if (calm.matches) return;
            root.classList.add('is-held');
            root.style.setProperty('--held', (x * 0.5).toFixed(1) + 'px');
            root.style.setProperty('--far', Math.min(1, Math.abs(x) / window.innerWidth).toFixed(3));
        });
        context.on(stage, 'pointerup', function (event) {
            const move = start && event.pointerId === start.id ? start.move : 0;
            if (Math.abs(move) < TURN) return rest();
            start = null; // The words stay where the finger left them, and the next page takes over from there.
            turns[move < 0 ? 'next' : 'prev'].click();
        });
        context.on(stage, 'pointercancel', rest);
        context.on(window, 'pageshow', rest);
        context.on(stage, 'click', function (event) { // The end of a movement is not a tap on the link under it.
            if (event.isTrusted && root.classList.contains('is-held')) event.preventDefault();
        }, true);

        // The picture of the next call is ready before a reader asks for it.
        const ready = function () {
            const screens = JSON.parse(turns.next.dataset.screens || '[]');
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
