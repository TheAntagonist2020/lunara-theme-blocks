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
    const NEWS = 'lunara-calls-news';
    let lent = []; // The elements that have another name now.
    let playing = null; // The change that a reader sees now.
    let early = null; // Where a finger came down during a change.

    const all = function (names) { return Array.from(document.querySelectorAll(names)); };
    const none = function (names) { return all(names).map(function (own) { return [own, 'none']; }); };
    const path = function (address) { return new URL(address, window.location.href).pathname; };
    const isCall = function () { return !!document.querySelector('.lunara-call-front'); };

    /** Give some elements another name, for one change. */
    function rename(list, change) {
        lent.forEach(function (one) { one[0].style.viewTransitionName = ''; });
        lent = list;
        lent.forEach(function (one) { one[0].style.viewTransitionName = one[1]; });
        const back = function () { if (lent === list) rename([]); };
        if (change) change.finished.then(back, back);
    }

    /** This page comes or goes as one picture, like each page of the site. */
    function whole(change) { rename(none(OWN + ', .lunara-header'), change); }

    /** A tile that is on the screen gets the names of the large picture and of its words. */
    function lend(address, change) {
        const tile = all('.lunara-calls-tile').find(function (one) { return path(one.href) === path(address); });
        const box = tile && tile.getBoundingClientRect(), image = tile && tile.querySelector('img');
        if (less.matches || !box || box.bottom < 60 || box.top > window.innerHeight - 20) return null;
        rename(none(OWN).concat([[tile.querySelector('.lunara-calls-words'), 'lunara-call-front']], image ? [[image, 'lunara-call']] : []), change);
        return tile;
    }

    /**
     * Tell the next page where the reader comes from, and which small picture grows into its
     * large one. Safari 18.2 to 26.1 has no other way to know. A browser can refuse to keep it.
     */
    function tell(small) {
        try {
            window.sessionStorage.setItem(NEWS, JSON.stringify([path(window.location.href), small]));
            return true;
        } catch (error) { return false; }
    }

    /** What the page before told, or null. */
    function told() {
        try {
            const news = JSON.parse(window.sessionStorage.getItem(NEWS));
            window.sessionStorage.removeItem(NEWS);
            return news;
        } catch (error) { return null; }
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

    /*
     * The parts of a page move on their own only when the other page has the same ones, and
     * knows of this. Without a partner they would lie on the other page, or on an open menu.
     */
    window.addEventListener('pageswap', function (event) {
        const change = event.viewTransition, to = change && event.activation && event.activation.entry;
        calm(change);
        if (!change) return;
        const near = to && to.url && path(to.url).split('/')[1] === path(window.location.href).split('/')[1];
        const tile = near && lend(to.url, change), image = tile && tile.querySelector('img');
        if (!(tile || (near && isCall())) || !tell((image && image.currentSrc) || '')) whole(change);
    });

    window.addEventListener('pagereveal', function (event) {
        const change = event.viewTransition, news = told();
        rename([]); // The browser can bring a page back as it was.
        calm(change);
        if (!change) return;
        const end = function () { if (playing === change) playing = null; };
        const type = function (name) { if (change.types) change.types.add(name); };
        playing = change;
        change.finished.then(end, end);
        if (!news) whole(change);
        else {
            const way = ['prev', 'next'].find(function (rel) { const link = document.querySelector('link[rel="' + rel + '"]'); return link && path(link.href) === news[0]; });
            if (way) type(way === 'prev' ? 'lunara-next' : 'lunara-prev');
            else if (!lend(news[0], change) && !isCall()) type('lunara-alone'); // No tile of that call is on the screen.
        }
        wait(news && news[1]);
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
