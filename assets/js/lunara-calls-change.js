/*
 * The change from one page of the Oscar predictions to the next: the picture of a tile
 * grows into the page of its call and back, and from one call to the next the words go
 * to the side. The browser asks for this before the new page shows, so
 * inc/oscar-calls.php prints it in the head. Without it the next page just comes.
 */
(function () {
    'use strict';

    /** Give the names of the large picture and of its words to a tile that is on the screen, for one change. */
    function lend(address, change) {
        const tile = Array.from(document.querySelectorAll('.lunara-calls-tile')).find(function (one) { return one.href === address.split('#')[0]; });
        const box = tile && tile.getBoundingClientRect();
        if (!box || box.bottom < 60 || box.top > window.innerHeight - 20) return;
        const names = Array.from(document.querySelectorAll('.lunara-call-picture, .lunara-call-shade, .lunara-call-front')).map(function (own) { return [own, 'none']; });
        names.push([tile.querySelector('.lunara-calls-words'), 'lunara-call-front']);
        if (tile.querySelector('img')) names.push([tile.querySelector('img'), 'lunara-call']);
        names.forEach(function (one) { one[0].style.viewTransitionName = one[1]; });
        const back = function () { names.forEach(function (one) { one[0].style.viewTransitionName = ''; }); };
        change.finished.then(back, back);
    }

    /** A browser can stop a change, for example when the bar of a phone moves. Then the page is just there. */
    function calm(change) { if (change) [change.ready, change.finished, change.updateCallbackDone].forEach(function (end) { if (end) end.catch(function () {}); }); }

    window.addEventListener('pageswap', function (event) {
        const to = event.viewTransition && event.activation && event.activation.entry;
        calm(event.viewTransition);
        if (to && to.url) lend(to.url, event.viewTransition);
    });

    window.addEventListener('pagereveal', function (event) {
        const change = event.viewTransition, from = change && window.navigation && window.navigation.activation && window.navigation.activation.from;
        calm(change);
        if (!from || !from.url) return;
        const way = ['prev', 'next'].find(function (rel) { const link = document.querySelector('link[rel="' + rel + '"]'); return link && link.href === from.url; });
        if (!way) lend(from.url, change);
        else if (change.types) change.types.add(way === 'prev' ? 'lunara-next' : 'lunara-prev');
    });
}());
