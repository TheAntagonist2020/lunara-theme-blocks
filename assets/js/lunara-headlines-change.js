/*
 * From a headline to its article, and back: the picture stays on the screen, and only the
 * words change. The browser asks for this before the new page shows, so
 * inc/journal-headlines.php prints it in the head. Without it the next page just comes.
 */
(function () {
    'use strict';

    const less = window.matchMedia('(prefers-reduced-motion: reduce)');
    const NEWS = 'lunara-headlines-news';
    let lent = []; // The elements that have a name now.
    let playing = null; // The change that a reader sees now.
    let early = null; // Where a finger came down during a change.
    let asked = ''; // The link of the last tap. Safari 18.2 to 26.1 has no other way to know where a reader goes.

    const path = function (address) { return address ? new URL(address, window.location.href).pathname : ''; };
    const seen = function (element) {
        const box = element ? element.getBoundingClientRect() : { width: 0 };
        return box.width > 0 && box.bottom > 80 && box.top < window.innerHeight - 20;
    };

    /**
     * What stays and what goes on this page, for a change from or to another one: the headline
     * that leads there with its picture and its list, or the picture and the words that open an article.
     */
    function parts(address) {
        const link = Array.from(document.querySelectorAll('.lunara-headlines li a[href]')).find(function (one) { return path(one.href) === path(address) && seen(one); });
        const stage = link ? link.closest('.lunara-headlines') : document.querySelector('.lunara-journal-opening');
        const screen = stage && stage.querySelector('.lunara-headlines-screen'), list = stage && stage.querySelector('.lunara-headlines-lists');
        if (less.matches || !seen(list)) return [];
        const header = document.querySelector('.lunara-header');
        return [[screen, 'lunara-lead'], [list, link ? 'lunara-list' : 'lunara-words'], [link && link.closest('li'), 'lunara-words'], [header, 'lunara-top']].filter(function (one) { return seen(one[0]) || (one[0] && one[0] === header && header.getBoundingClientRect().bottom > 0); });
    }

    /** Give some elements a name for one change. */
    function lend(list, change) {
        lent.forEach(function (one) { one[0].style.viewTransitionName = ''; });
        lent = list;
        lent.forEach(function (one) { one[0].style.viewTransitionName = one[1]; });
        const back = function () { if (lent === list) lend([]); };
        if (change) change.finished.then(back, back);
    }

    /** Tell the next page where the reader comes from. A browser can refuse to keep it. */
    function tell() {
        try {
            window.sessionStorage.setItem(NEWS, path(window.location.href));
            return true;
        } catch (error) { return false; }
    }

    function told() {
        try {
            const news = window.sessionStorage.getItem(NEWS);
            window.sessionStorage.removeItem(NEWS);
            return news;
        } catch (error) { return null; }
    }

    /** A browser can stop a change, for example when the bar of a phone moves. Then the page is just there. */
    function calm(change) { if (change) [change.ready, change.finished, change.updateCallbackDone].forEach(function (end) { if (end) end.catch(function () {}); }); }

    window.addEventListener('pageswap', function (event) {
        const change = event.viewTransition, to = event.activation && event.activation.entry ? event.activation.entry.url : asked;
        calm(change);
        const names = change && to ? parts(to) : [];
        if (names.length && tell()) lend(names, change);
    });

    window.addEventListener('pagereveal', function (event) {
        const change = event.viewTransition, from = told();
        asked = '';
        lend([]); // The browser can bring a page back as it was.
        calm(change);
        if (!change || !from) return;
        const end = function () { if (playing === change) playing = null; };
        playing = change;
        change.finished.then(end, end);
        if (change.types) change.types.add('lunara-headlines');
        lend(parts(from), change);
    });

    /*
     * During a change the browser gives each touch to the page, and not to what is under the
     * finger. So a finger ends the change, and its tap goes to the link.
     */
    window.addEventListener('pointerdown', function (event) {
        early = playing ? [event.clientX, event.clientY] : null;
        if (playing) playing.skipTransition();
    }, true);
    window.addEventListener('click', function (event) {
        const down = early, link = event.target.closest && event.target.closest('a[href]');
        early = null;
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return; // A new tab, so this page stays.
        asked = link ? link.href : asked;
        if (!down || event.target !== document.documentElement || Math.hypot(event.clientX - down[0], event.clientY - down[1]) > 10) return;
        const under = document.elementFromPoint(event.clientX, event.clientY), wanted = under && under.closest('a, button, summary, input');
        if (wanted) wanted[wanted.matches('input') ? 'focus' : 'click']();
    }, true);
}());
