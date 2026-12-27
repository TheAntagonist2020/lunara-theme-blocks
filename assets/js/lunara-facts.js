/*
 * The Oscar facts as a deck: a tap, a swipe, a key or a finger on the line of colors brings the next fact without a
 * new page. And the fact of the day on the front page of the Oscars. Needs lunara-frames.js.
 *
 * inc/oscar-facts.php prints the first fact, the links to the others, and the pictures of all of them.
 */
(function () {
    'use strict';

    const F = window.LunaraFrames;
    if (!F) return;

    const { make, find } = F;
    const plain = name => name.replace("Federico Fellini's 8-1/2", '8½');
    /** The words of a fact in pairs for F.say(): those that shine stand in `mark`. */
    const split = fact => {
        const at = fact.mark ? fact.text.indexOf(fact.mark) : -1;
        return at < 0 ? [[fact.text, true]] : [[fact.text.slice(0, at), false], [fact.mark, true], [fact.text.slice(at + fact.mark.length), false]];
    };
    /** The class that a fact with many words needs. As lunara_oscar_fact_size(). */
    const size = ({ text }) => text.length > 175 ? ' is-long' : text.length > 118 ? ' is-middle' : '';
    /** The films of a fact, each one time, as in lunara_oscar_fact_films(). */
    const films = fact => fact.cuts.filter((cut, k, all) => cut.film && all.findIndex(other => other.film === cut.film) === k);
    const entry = fact => ({ fact, c: fact.c.length ? fact.c : [fact.k], k: fact.k, alt: films(fact).map(cut => plain(cut.film)).join(', '), cuts: fact.cuts });
    const sizes = n => n > 3 ? '(min-width: 1000px) 75vh, 60vw' : '(min-width: 1000px) max(62vw, 150vh), 100vw'; // As in inc/oscar-facts.php
    const ready = (facts, from) => [1, 2].forEach(step => { // The next two come at once.
        const next = facts[(from + step) % facts.length];
        next.cuts.forEach(cut => { F.picture(cut.still, F.wide(cut, sizes(next.cuts.length))).catch(() => {}); });
    });

    window.LunaraApp.register('frames-facts', async (root, context) => {
        const page = root.querySelector('[data-lunara-frames="facts"]');
        if (!page) return;
        const cards = Array.from(page.querySelectorAll('[data-fact]')), ids = cards.map(card => Number(card.dataset.fact));
        const stage = find(page, 'fact-stage');
        if (!stage || ids.length < 2) return;
        const known = new Map((await F.list(page.dataset.facts)).map(fact => [fact.id, fact]));
        const facts = ids.map(id => known.get(id)).filter(Boolean);
        const words = find(stage, 'fact-words'), text = find(stage, 'fact-text'), more = find(stage, 'fact-more'), links = find(stage, 'fact-links');
        const foot = find(stage, 'fact-foot'), count = find(stage, 'fact-count');
        const [site] = document.title.match(/ [^\w\s] [^–|]+$/) || ['']; // The name of the site at the end of the title
        const start = facts.findIndex(fact => fact.id === Number(page.dataset.at));
        if (start < 0) return;
        text.setAttribute('aria-live', 'polite');

        const line = make('div', 'cells');
        stage.insertBefore(line, words);
        const cells = new F.Cells(line, 'Move through the facts', (n, end) => {
            if (!end) cells.go(n, facts[n].hook, 160);
            if (scene.at !== n) scene.go(n);
        }, context);

        // On a computer the words have the height of the screen. Their letters get smaller until everything fits.
        const fit = () => {
            text.style.fontSize = '';
            let size = parseFloat(window.getComputedStyle(text).fontSize);
            while (size > 20 && words.scrollHeight > words.clientHeight + 1) text.style.fontSize = (size *= .95).toFixed(2) + 'px';
        };
        F.sized(words, fit, context);
        const index = find(page, 'fact-index');
        F.sized(index, () => { // The cards at a side of the screen, where a phone on its side has its camera
            const wide = index.clientWidth;
            cards.map(card => [card, card.offsetLeft, card.offsetLeft + card.offsetWidth]).forEach(([card, from, to]) => { card.classList.toggle('at-left', from < 2); card.classList.toggle('at-right', to > wide - 2); });
        }, context);
        if (document.fonts) document.fonts.ready.then(fit);

        let note = 0;
        const tell = ({ fact }, how) => {
            const n = facts.indexOf(fact);
            cells.go(n, fact.hook);
            if (how === 'start') return; // The server printed it.
            F.paint(stage, fact);
            text.className = 'lunara-frames-fact-text' + size(fact);
            F.say(text, split(fact));
            more.replaceChildren(...fact.more.map(part => make('p', '', part)));
            more.hidden = !fact.more.length;
            links.replaceChildren(...films(fact).filter(cut => /^tt\d+$/.test(cut.tt)).map(cut => F.link(plain(cut.film), '/oscars/title/' + cut.tt + '/')));
            links.hidden = !links.childElementCount;
            fit();
            count.textContent = (n + 1) + ' of ' + facts.length;
            Array.from(foot.querySelectorAll('a')).forEach(link => { link.href = facts[(n + (link.rel === 'next' ? 1 : facts.length - 1)) % facts.length].url; });
            window.clearTimeout(note);
            note = window.setTimeout(() => { // The address and the title follow when the reader rests on a fact.
                window.history.replaceState(window.history.state, '', fact.url);
                document.title = fact.title + site;
            }, 900);
            ready(facts, n);
        };
        const scene = new F.Scene(find(stage, 'scene'), sizes, tell);
        scene.list = facts.map(entry);
        scene.at = start;
        cells.set(facts);
        tell(scene.now, 'start');
        scene.follow(stage);
        ready(facts, start);

        const plainTap = event => !(event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button);
        context.on(foot, 'click', event => {
            const link = event.target.closest('a');
            if (!link || !plainTap(event)) return;
            event.preventDefault();
            scene.go(scene.at + (link.rel === 'next' ? 1 : -1));
        });
        cards.forEach(card => context.on(card, 'click', event => {
            const n = facts.findIndex(fact => fact.id === Number(card.dataset.fact));
            if (n < 0 || !plainTap(event)) return;
            event.preventDefault();
            scene.go(n);
            F.top();
            const next = foot.querySelector('[rel=next]');
            if (event.detail === 0 && next) next.focus({ preventScroll: true }); // From the keyboard
        }));
        context.on(document, 'keydown', event => {
            const step = { ArrowRight: 1, ArrowLeft: -1 }[event.key];
            if (!step || event.metaKey || event.ctrlKey || event.altKey || event.shiftKey || event.defaultPrevented) return;
            if (event.target.closest('input, textarea, select, [contenteditable], [role=slider], dialog') || stage.getBoundingClientRect().bottom < window.innerHeight * .4) return;
            event.preventDefault();
            scene.go(scene.at + step);
        });
        context.cleanup(() => window.clearTimeout(note));
    });

    /** The fact of the day. The page can be a copy of yesterday, so the script counts the day again. */
    window.LunaraApp.register('frames-day', async (root, context) => {
        const band = root.querySelector('[data-lunara-frames="day"]');
        if (!band) return;
        const text = find(band, 'day-text'), button = band.querySelector('button');
        const facts = await F.list(band.dataset.facts), count = facts.length;
        if (!count) return;
        const day = Math.floor((Date.now() / 36e5 + Number(band.dataset.clock)) / 24);
        const today = day * (count % 17 ? 17 : 13) % count;
        const scene = new F.Scene(find(band, 'scene'), n => n > 3 ? '(min-width: 1000px) 420px, 60vw' : '(min-width: 1000px) min(64vw, 860px), 100vw', ({ fact }, how) => {
            F.paint(band, fact);
            text.className = 'lunara-frames-day-text' + size(fact);
            F.say(text, split(fact), how === 'cut');
        });
        scene.list = facts.map(entry);
        scene.at = today;
        if (facts[today].id !== Number(band.dataset.at)) scene.go(today, 'cut');
        scene.follow(band);
        text.setAttribute('aria-live', 'polite');
        button.hidden = count < 2;
        context.on(button, 'click', () => { scene.go(scene.at + 1); });
    });
})();
