/*
 * The change from one page of the Oscar predictions to the next: the picture of a tile
 * grows into the page of its call and back, and from one call to the next the words go
 * to the side. The browser asks for this before the new page shows, so
 * inc/oscar-calls.php prints it in the head. Without it the next page just comes.
 */
(function () {
    'use strict';

    const less = window.matchMedia('(prefers-reduced-motion: reduce)');
    const OWN = '.lunara-call-picture, .lunara-call-shade, .lunara-call-front';
    const KEPT = 'lunara-calls-picture';
    let lent = []; // The elements that have another name now.
    let playing = null; // The change that a reader sees now.
    let early = null; // Where a finger came down during a change.

    const all = function (names) { return Array.from(document.querySelectorAll(names)); };
    const none = function (names) { return all(names).map(function (own) { return [own, 'none']; }); };
    const part = function (address) { return new URL(address, window.location.href).pathname.split('/')[1]; };

    /** Give some elements another name, for one change. */
    function rename(list, change) {
        lent.forEach(function (one) { one[0].style.viewTransitionName = ''; });
        lent = list;
        lent.forEach(function (one) { one[0].style.viewTransitionName = one[1]; });
        const back = function () { if (lent === list) rename([]); };
        if (change) change.finished.then(back, back);
    }

    /** A tile that is on the screen gets the names of the large picture and of its words. */
    function lend(address, change) {
        const tile = all('.lunara-calls-tile').find(function (one) { return one.href === address.split('#')[0]; });
        const box = tile && tile.getBoundingClientRect(), image = tile && tile.querySelector('img');
        if (less.matches || !box || box.bottom < 60 || box.top > window.innerHeight - 20) return null;
        rename(none(OWN).concat([[tile.querySelector('.lunara-calls-words'), 'lunara-call-front']], image ? [[image, 'lunara-call']] : []), change);
        return image;
    }

    /** Keep the small picture of a tile for the next page, or take it from the page before. */
    function kept(address) {
        try {
            if (address) return window.sessionStorage.setItem(KEPT, address);
            const last = window.sessionStorage.getItem(KEPT);
            window.sessionStorage.removeItem(KEPT);
            return last;
        } catch (error) { return ''; } // A browser can refuse to keep anything.
    }

    /**
     * On a slow connection the large picture comes after its page. Until then the picture of
     * the tile stands in its place. Without one, the large picture comes up softly.
     */
    function wait(small) {
        const image = document.querySelector('.lunara-call-picture');
        if (!image || image.complete) return;
        const source = Array.from(image.parentElement.children).find(function (one) { return one.media && window.matchMedia(one.media).matches; }) || image;
        if (small && (source.srcset || image.src).includes(small.split('?')[0])) { // The same picture, in another size.
            image.style.backgroundImage = 'url("' + small + '")';
            return;
        }
        const here = function () { image.classList.remove('is-late'); };
        window.setTimeout(function () { if (!image.complete) image.classList.add('is-late'); }, 100); // From a cache it comes sooner, and the change shows it.
        image.addEventListener('load', here);
        image.addEventListener('error', here);
    }

    /** A browser can stop a change, for example when the bar of a phone moves. Then the page is just there. */
    function calm(change) { if (change) [change.ready, change.finished, change.updateCallbackDone].forEach(function (end) { if (end) end.catch(function () {}); }); }

    window.addEventListener('pageswap', function (event) {
        const change = event.viewTransition, to = change && event.activation && event.activation.entry;
        calm(change);
        if (!to || !to.url) return;
        // For another part of the site this page is one picture. Its own parts would lie on an open menu.
        if (part(to.url) !== part(window.location.href)) return rename(none(OWN + ', .lunara-header'), change);
        const image = lend(to.url, change);
        if (image && image.currentSrc) kept(image.currentSrc);
    });

    window.addEventListener('pagereveal', function (event) {
        const change = event.viewTransition, from = change && window.navigation && window.navigation.activation && window.navigation.activation.from, small = kept();
        rename([]); // The browser can bring a page back as it was.
        calm(change);
        if (!change) return;
        const end = function () { if (playing === change) playing = null; };
        playing = change;
        change.finished.then(end, end);
        if (!from || !from.url || part(from.url) !== part(window.location.href)) return;
        const way = ['prev', 'next'].find(function (rel) { const link = document.querySelector('link[rel="' + rel + '"]'); return link && link.href === from.url; });
        if (!way) lend(from.url, change);
        else if (change.types) change.types.add(way === 'prev' ? 'lunara-next' : 'lunara-prev');
        wait(small);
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
        const down = early;
        early = null;
        if (!down || event.target !== document.documentElement || Math.hypot(event.clientX - down[0], event.clientY - down[1]) > 10) return;
        const under = document.elementFromPoint(event.clientX, event.clientY), link = under && under.closest('a, button');
        if (link) link.click();
    }, true);
}());
