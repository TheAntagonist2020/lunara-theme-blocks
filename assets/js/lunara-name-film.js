/*
 * Name the film: the first words of a review come one after the other, and a
 * reader names the film from four posters.
 *
 * The page prints one film: the line, four links, and all facts in data-puzzle.
 * That is enough for the film of the day. The list of all films is fetched for
 * another film, or when the page comes from a cache and its day is over.
 *
 * The words come in the rhythm of speech, only while the section is on the
 * screen. How many of them a reader needed is the result. The days in a row stay
 * in this browser.
 */
(function () {
    'use strict';

    if (!window.LunaraApp) return;

    const STORE = 'lunara-name-film'; // The last day: its film, whether the reader was right, the words, the days in a row. And the films this reader had.
    const NAME = 0, YEAR = 1, DIRECTOR = 2, SCORE = 3, URL = 4, KEY = 5, POSTER = 6, TAKE = 7, LINE = 8, FOUR = 9;
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)');

    /** What this browser keeps. A private window keeps nothing. */
    function recall() {
        try {
            const kept = JSON.parse(window.localStorage.getItem(STORE));
            return kept && typeof kept === 'object' ? kept : {};
        } catch (error) { return {}; }
    }
    function keep(value) {
        try { window.localStorage.setItem(STORE, JSON.stringify(value)); } catch (error) { /* See recall. */ }
    }

    function make(tag, name, words) {
        const element = document.createElement(tag);
        if (name) element.className = 'lunara-name-film-' + name;
        if (words !== undefined) element.textContent = words;
        return element;
    }

    /** A long word can break before the syllable that starts nearest to its middle. */
    function soft(name) {
        return name.replace(/\p{L}{9,}/gu, function (word) {
            const starts = Array.from(word.matchAll(/(?:[bcfgpt][lr]|dr|[cpstw]h|s[cknpt]|[^aeiouy])[aeiouy]/gi), function (start) { return start.index; });
            const far = function (at) { return Math.abs(at - word.length / 2); };
            const at = starts.sort(function (a, b) { return far(a) - far(b); })[0];
            return at > 2 ? word.slice(0, at) + '\u00AD' + word.slice(at) : word;
        });
    }

    /** A date as days, in the time of the reader. */
    function dayOf(date) { return Math.round(Date.UTC(date.getFullYear(), date.getMonth(), date.getDate()) / 864e5); }
    function dayFrom(text) { return Math.round(Date.parse(text + 'T00:00:00Z') / 864e5); }

    function inWords(count) { return count + (count === 1 ? ' word' : ' words'); }

    function mount(root, context) {
        const part = function (name) { return root.querySelector('.lunara-name-film-' + name); };
        const copy = part('copy'), count = part('count'), line = part('line'), stage = part('stage'), row = part('four');
        const told = part('told'), verdict = part('verdict'), name = part('name'), facts = part('facts'), take = part('take');
        const ways = part('ways'), all = part('all'), read = part('read'), next = part('next'), share = part('share');
        const text = make('span', 'words'), ground = make('div', 'ground'), flood = ground.appendChild(make('canvas', 'flood'));
        const plain = document.createElement('span'), spoken = document.createElement('p');
        const today = dayOf(new Date()), question = copy.textContent, had = new Set(recall().had);
        const asked = new URLSearchParams(window.location.search).get('name-the-film'); // The film that a friend sent.

        let puzzle;
        try { puzzle = JSON.parse(root.dataset.puzzle); } catch (error) { return; }
        let daily = root.dataset.day ? dayFrom(root.dataset.day) : 0; // The day that this film belongs to; 0 for any other film.
        let friend = asked ? /^#after-(\d+)$/.exec(window.location.hash) : null; // How many words the friend needed.
        let list = null;           // All films, once they are here.
        let later = null;          // The film after this one, with its posters on the way.
        let words = [];            // The words of the line.
        let shown = 0;             // How many of them came.
        let phase = 'wait';        // 'wait', 'ask' while the reader can choose, and then 'told'.
        let seen = false;          // Whether the section is on the screen.
        let timer = null;
        let streak = 0;            // Films in a row, on this visit.
        let result = 0;            // The words that this reader needed; 0 without the right answer.

        /* ---- The words ---------------------------------------------------- */

        function write(source) {
            text.textContent = '';
            words = (source.match(/(?:\|[^|]*\||[^\s|])+/g) || []).map(function (word) {
                const element = make('span', 'word'), inside = element.appendChild(document.createElement('span'));
                word.split('|').forEach(function (piece, n) {
                    if (n % 2) inside.appendChild(make('span', 'gap')).appendChild(document.createElement('span')).textContent = piece;
                    else if (piece) inside.append(piece);
                });
                text.append(element, ' ');
                return element;
            });
            shown = 0;
        }

        /** How long the eye and the ear stay on a word. */
        function rest(word) {
            const said = word.textContent;
            return 150 + 30 * Math.min(said.length, 12) + (/[.!?…]["”’]?$/.test(said) ? 340 : /[,;:—–]$/.test(said) ? 170 : 0);
        }

        function tell() {
            count.textContent = '';
            count.append(make('b', '', shown), ' of ' + inWords(words.length));
        }

        function speak() {
            window.clearTimeout(timer);
            timer = null;
            if (!seen || shown >= words.length || document.hidden || phase !== 'ask') return;
            words[shown].classList.add('is-in');
            shown += 1;
            tell();
            all.hidden = shown >= words.length;
            timer = context.timeout(speak, rest(words[shown - 1]));
        }

        /** All words that did not come yet, one close after the other. */
        function finish() {
            window.clearTimeout(timer);
            words.slice(shown).forEach(function (word, n) {
                word.style.setProperty('--wait', n * 22 + 'ms');
                word.classList.add('is-in');
            });
            all.hidden = true;
        }

        /* ---- The room that things have ------------------------------------- */

        /** The largest type that fits the place of the line. And light that reaches both edges of the screen, where the ground does. */
        function fit() {
            if (window.getComputedStyle(root).clipPath !== 'none') {
                const box = root.getBoundingClientRect();
                root.style.setProperty('--film-left', -box.left + 'px');
                root.style.setProperty('--film-right', box.right - document.documentElement.clientWidth + 'px');
            }
            line.style.cssText = '--film-fit:9'; // The stylesheet then gives the largest size.
            const high = line.clientHeight, wide = line.clientWidth;
            let low = 16, top = parseFloat(window.getComputedStyle(line).fontSize);
            for (let n = 0, size = top; n < 8 && high; n += 1) {
                line.style.fontSize = size + 'px';
                if (text.offsetHeight <= high && text.scrollWidth <= wide) low = size;
                else top = size;
                if (low === top) break;
                size = (low + top) / 2;
            }
            line.style.fontSize = low + 'px';
        }

        /** The answer stands beside its poster. When it is too high, its type gets smaller, then the title of the review goes, and then the type gets smaller still. */
        function trim() {
            const high = function () { return verdict.getBoundingClientRect().top < stage.getBoundingClientRect().top - 1; };
            const size = function (part) { told.style.setProperty('--long', part); };
            size(1);
            take.hidden = !puzzle.film[TAKE];
            if (high()) size(0.8);
            if (high()) take.hidden = true;
            if (high()) size(0.66);
        }

        /** The names under the posters. A word that is wider than its place gets a hyphen. */
        function label() {
            row.querySelectorAll('button').forEach(function (button) {
                const film = button.getAttribute('aria-label'), place = button.lastChild;
                const fits = function (words) {
                    place.textContent = words;
                    return place.scrollWidth <= place.clientWidth;
                };
                place.style.overflowWrap = '';
                if (fits(film)) return;
                place.textContent = film.split(' ').map(function (word) { return fits(word) ? word : soft(word); }).join(' ');
                place.style.overflowWrap = 'break-word';
            });
        }

        function arrange() {
            if (words.length) fit();
            if (phase === 'told') trim();
            else label();
        }

        /* ---- The posters -------------------------------------------------- */

        /** An address with enough pixels for this width on this screen. */
        function sharp(poster, width) {
            const pixels = width * Math.min(3, window.devicePixelRatio || 1), size = pixels <= 360 ? 342 : pixels <= 540 ? 500 : 780;
            return poster.charAt(0) === '/' ? 'https://image.tmdb.org/t/p/w' + size + poster : poster.replace(/\bresize=\d+(?:,|%2C)\d+/i, 'resize=' + size + '%2C' + Math.round(size * 1.5));
        }

        /** The colours of a poster, as a few large dots that melt into light. In 2 steps, so that a large screen shows no squares. */
        function melt(canvas, image) {
            const dots = document.createElement('canvas'), few = dots.getContext('2d'), many = canvas.getContext('2d');
            if (!few || !many || !image.naturalWidth) return;
            dots.width = 6;
            dots.height = 9;
            few.drawImage(image, 0, 0, 6, 9);
            few.globalCompositeOperation = 'multiply'; // No light so bright that words on it are hard to read.
            few.fillStyle = '#b0a8a0';
            few.fillRect(0, 0, 6, 9);
            canvas.width = 96;
            canvas.height = 144;
            many.imageSmoothingQuality = 'high';
            many.drawImage(dots, 0, 0, 96, 144);
        }

        function deal() {
            const width = stage.clientWidth / 4;
            row.textContent = '';
            puzzle.four.forEach(function (one, n) {
                const item = document.createElement('li'), button = document.createElement('button'), glow = make('canvas', 'glow'), image = new Image();
                item.style.setProperty('--n', n);
                item.className = 'is-new';
                button.type = 'button';
                image.alt = '';
                image.decoding = 'async';
                image.onload = function () { melt(glow, image); };
                image.src = sharp(one[POSTER], width);
                button.setAttribute('aria-label', one[NAME]);
                button.append(glow, image, document.createElement('span'));
                context.on(button, 'click', function (event) {
                    event.stopPropagation(); // The poster can become a link now, and this tap must not open it.
                    choose(n, !event.detail);
                });
                context.on(button, 'pointermove', tilt);
                context.on(button, 'pointerleave', flat);
                item.append(button);
                row.append(item);
            });
            label();
        }

        /** A poster turns towards the mouse. */
        function tilt(event) {
            if (event.pointerType !== 'mouse' || calm.matches || phase !== 'ask') return;
            const box = event.currentTarget.parentNode.getBoundingClientRect(), style = event.currentTarget.style;
            const x = (event.clientX - box.left) / box.width, y = (event.clientY - box.top) / box.height;
            style.setProperty('--turn-x', (0.5 - y) * 16 + 'deg');
            style.setProperty('--turn-y', (x - 0.5) * 20 + 'deg');
            style.setProperty('--shine-x', x * 100 + '%');
            style.setProperty('--shine-y', y * 100 + '%');
        }
        function flat(event) {
            event.currentTarget.style.removeProperty('--turn-x');
            event.currentTarget.style.removeProperty('--turn-y');
        }

        /* ---- One film ------------------------------------------------------ */

        /** Put the line and the posters in their places. The words wait. */
        function open() {
            const film = puzzle.film;
            root.classList.remove('is-told', 'is-right', 'is-wrong', 'is-still', 'is-settled', 'is-leaving');
            write(film[LINE]);
            plain.textContent = film[LINE].replace(/\|[^|]*\|/g, 'the film');
            told.hidden = ways.hidden = true;
            count.hidden = calm.matches;
            tell();
            deal();
            fit();
            phase = 'ask';
            all.hidden = calm.matches;
            if (calm.matches) finish();
        }

        /** The posters come to the table, and then the words begin. */
        function play(wait) {
            const waiting = row.querySelectorAll('.is-new').length;
            window.clearTimeout(timer);
            if (!seen || phase !== 'ask') return;
            context.frame(function () { row.querySelectorAll('.is-new').forEach(function (item) { item.classList.remove('is-new'); }); });
            if (!calm.matches) timer = context.timeout(speak, waiting ? wait + 600 : wait);
        }

        /* ---- The answer ----------------------------------------------------- */

        function choose(n, byKey) {
            if (phase !== 'ask') return;
            const key = puzzle.film[KEY], right = puzzle.four[n][KEY] === key, after = calm.matches ? 0 : shown;
            const kept = recall();
            had.add(key);
            kept.had = Array.from(had).slice(-400);
            if (daily) {
                kept.days = right ? (kept.right && kept.day === daily - 1 ? kept.days + 1 : 1) : 0;
                kept.day = daily;
                kept.film = key;
                kept.right = right;
                kept.words = after;
            } else streak = right ? streak + 1 : 0;
            keep(kept);
            show(right, after, n);
            spoken.textContent = verdict.textContent + ' ' + puzzle.film[NAME] + '.';
            if (byKey) read.focus({ preventScroll: true });
            prepare();
        }

        /**
         * What the film is.
         *
         * right  Whether the reader named it.
         * after  How many words the reader needed; 0 when the words did not come one by one.
         * n      The poster that the reader chose, or -1 when the answer is from before.
         */
        function show(right, after, n) {
            const film = puzzle.film, item = row.children[puzzle.four.findIndex(function (one) { return one[KEY] === film[KEY]; })];
            const button = item.firstChild, image = item.querySelector('img'), before = item.getBoundingClientRect();
            const inRow = daily ? (right ? recall().days : 0) : streak;
            phase = 'told';
            result = right ? after : 0;
            finish();

            verdict.textContent = right ? (after ? 'Right, after ' + inWords(after) + '.' : 'Right.') : 'Not this time. The film is:';
            if (result && friend && Number(friend[1])) verdict.append(' Your friend: ' + friend[1] + '.');
            name.textContent = film[NAME];
            facts.textContent = [film[YEAR], film[DIRECTOR]].filter(Boolean).join(' · ');
            if (film[SCORE]) {
                const stars = document.createElement('span');
                stars.className = 'lunara-stars';
                stars.setAttribute('role', 'img');
                stars.setAttribute('aria-label', film[SCORE] + ' out of 5 stars');
                stars.textContent = '★'.repeat(Math.floor(film[SCORE])) + (film[SCORE] % 1 ? '½' : '');
                facts.append(stars);
            }
            take.textContent = film[TAKE];
            read.href = film[URL];
            told.hidden = ways.hidden = false;
            count.hidden = calm.matches && !daily && inRow < 2;
            if (inRow > 1) {
                count.textContent = '';
                count.append(make('b', '', inRow), daily ? ' days in a row' : ' in a row');
            } else if (daily) count.textContent = 'Film of the day';

            Array.from(row.children).forEach(function (one, i) {
                one.classList.remove('is-new');
                one.classList.toggle('is-film', one === item);
                one.classList.toggle('is-gone', one !== item);
                one.classList.toggle('is-choice', i === n);
            });
            root.classList.toggle('is-still', n < 0);
            root.classList.add('is-told', right ? 'is-right' : 'is-wrong');
            trim();

            // The poster is now a door to the review, as large as its new place.
            const link = document.createElement('a');
            link.href = film[URL];
            link.tabIndex = -1;
            link.setAttribute('aria-hidden', 'true');
            link.append.apply(link, Array.from(button.childNodes));
            button.replaceWith(link);
            context.timeout(function () { if (phase === 'told') root.classList.add('is-settled'); }, n < 0 ? 0 : 900);
            const now = item.getBoundingClientRect(), whole = ground.getBoundingClientRect(), better = new Image();
            better.src = sharp(film[POSTER], now.width);
            better.decode().then(function () { if (image.isConnected) image.src = better.src; }, function () {});
            root.style.setProperty('--from-x', (now.left + now.width / 2 - whole.left) / whole.width * 100 + '%');
            root.style.setProperty('--from-y', (now.top + now.height / 2 - whole.top) / whole.height * 100 + '%');
            if (image.complete) melt(flood, image);
            else image.addEventListener('load', function () { melt(flood, image); }, { once: true });

            if (n < 0 || calm.matches || !item.animate) return;
            item.animate([
                { transformOrigin: '0 0', transform: 'translate(' + (before.left - now.left) + 'px, ' + (before.top - now.top) + 'px) scale(' + before.width / now.width + ')' },
                { transformOrigin: '0 0', transform: 'none' }
            ], { duration: 760, delay: right ? 60 : 340, fill: 'backwards', easing: 'cubic-bezier(.2, 1.12, .3, 1)' });
        }

        /* ---- Other films ---------------------------------------------------- */

        async function load() {
            if (list) return;
            const answer = await window.fetch(root.dataset.lunaraNameFilm, { signal: context.signal });
            if (!answer.ok) throw new Error(String(answer.status));
            list = await answer.json();
        }

        function puzzleAt(index) {
            const film = list.films[index];
            return { film: film, four: film[FOUR].map(function (at) { return list.films[at]; }) };
        }

        /** The film after this one, with its posters, so that a tap brings it at once. */
        async function prepare() {
            try {
                await load();
                const free = function () { return list.films.map(function (film, i) { return i; }).filter(function (i) { return !had.has(list.films[i][KEY]); }); };
                if (!free().length) {
                    had.clear();
                    had.add(puzzle.film[KEY]);
                }
                const open = free();
                later = puzzleAt(open[Math.floor(Math.random() * open.length)]);
                later.four.forEach(function (one) { new Image().src = sharp(one[POSTER], stage.clientWidth / 4); });
            } catch (error) { next.hidden = true; }
        }

        async function another(event) {
            const byKey = !event.detail;
            if (phase !== 'told') return;
            phase = 'wait';
            if (!later) await prepare();
            if (!later) { phase = 'told'; return; }
            root.classList.add('is-leaving');
            context.timeout(function () {
                puzzle = later;
                later = friend = null;
                daily = 0;
                copy.textContent = question;
                open();
                if (byKey) row.querySelector('button').focus({ preventScroll: true });
                play(100);
            }, calm.matches ? 0 : 240);
        }

        /* ---- For a friend ------------------------------------------------------ */

        /** Send the line with its film hidden, and how many words this reader needed. */
        async function pass() {
            const label = share.textContent, film = puzzle.film;
            const url = window.location.origin + window.location.pathname + '?name-the-film=' + film[KEY] + '#after-' + result;
            const message = '“' + film[LINE].replace(/\|[^|]*\|/g, '▇▇▇▇') + '”\n' + (result ? 'I named this film after ' + inWords(result) + '. Can you?' : 'Which film is it?');
            const say = function (answer) {
                share.textContent = answer;
                share.classList.add('is-said');
                context.timeout(function () { share.textContent = label; share.classList.remove('is-said'); }, 2600);
            };
            if (share.classList.contains('is-said')) return;
            try {
                if (navigator.share && window.matchMedia('(pointer: coarse)').matches) {
                    await navigator.share({ text: message, url: url });
                    return;
                }
                await navigator.clipboard.writeText(message + '\n' + url);
                say('Copied');
            } catch (error) {
                if (error && error.name === 'AbortError') return;
                window.history.replaceState(window.history.state, '', url);
                say('Copy the address of this page');
            }
        }

        /* ---- Start ---------------------------------------------------------------- */

        /** A page from a cache can hold another film than the one of this day, or than the one that a friend sent. */
        async function begin() {
            if (asked ? asked !== puzzle.film[KEY] : daily !== today) {
                try {
                    await load();
                    const now = list.days[(today - dayFrom(list.start) + list.days.length) % list.days.length];
                    const sent = list.films.findIndex(function (film) { return film[KEY] === asked; });
                    puzzle = puzzleAt(sent < 0 ? now : sent);
                    daily = sent < 0 || sent === now ? today : 0;
                    if (sent < 0) friend = null;
                } catch (error) { daily = 0; friend = null; } // Any film is better than none.
            } else if (daily !== today) daily = 0;

            const kept = recall();
            open();
            if (daily && kept.day === daily && kept.film === puzzle.film[KEY]) {
                show(kept.right, kept.words, -1);
                prepare();
            } else if (friend) {
                copy.textContent = Number(friend[1]) ? 'A friend named it after ' + inWords(Number(friend[1])) + '. Can you?' : 'A friend did not name this film. Can you?';
            }
            play(400);
        }

        plain.className = spoken.className = 'lunara-screen-reader-text';
        spoken.setAttribute('aria-live', 'polite');
        text.setAttribute('aria-hidden', 'true');
        line.textContent = '';
        line.append(plain, text);
        part('inner').append(spoken);
        root.prepend(ground);
        root.classList.add('is-on');

        context.on(all, 'click', function () {
            finish();
            shown = words.length;
            tell();
        });
        context.on(next, 'click', another);
        context.on(share, 'click', pass);
        context.on(document, 'visibilitychange', function () { play(300); });

        const near = context.observe(new IntersectionObserver(function (entries) {
            if (!entries.some(function (entry) { return entry.isIntersecting; })) return;
            near.disconnect();
            begin();
        }, { rootMargin: '700px 0px' }));

        context.observe(new IntersectionObserver(function (entries) {
            const entry = entries[entries.length - 1], visible = entry.intersectionRect.height / Math.min(entry.boundingClientRect.height, window.innerHeight);
            root.classList.toggle('is-seen', entry.isIntersecting);
            if (seen === (visible >= (seen ? 0.3 : 0.75))) return;
            seen = !seen;
            play(400);
        }, { threshold: [0, 0.1, 0.2, 0.3, 0.4, 0.5, 0.6, 0.7, 0.8, 0.9, 1] })).observe(root);

        let width = line.clientWidth;
        context.observe(new ResizeObserver(function () {
            if (line.clientWidth === width) return;
            width = line.clientWidth;
            arrange();
        })).observe(line);
        document.fonts.ready.then(arrange);

        if (friend) root.scrollIntoView({ block: 'center', behavior: 'instant' });
        near.observe(root);
    }

    window.LunaraApp.register('name-film', function (page, context) {
        page.querySelectorAll('[data-lunara-name-film]').forEach(function (root) { mount(root, context); });
    });
}());
