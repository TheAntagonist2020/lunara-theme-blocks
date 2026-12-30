/*
 * The Debrief on the homepage: "Seen Babylon? Watch these 3 next."
 *
 * A gold line goes from the film that the reader saw to each of three others, one after another, and says in plain words
 * why that film stands there. Then each film opens in turn: its scene grows, and the note of the critic comes. The last
 * view shows all three together, and after it the next film begins. A tap on a film, or on Pause, stops this. A film with
 * a review of its own can take the first place, and the row below the scene offers every reviewed film.
 */
(function () {
    'use strict';

    if (!window.LunaraApp) return;

    // The same line as in the stylesheet: from here on the lines go to the side, below it they go down.
    const broad = window.matchMedia('(min-width: 900px), (min-width: 640px) and (max-height: 520px)');
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)');
    const spare = navigator.connection && navigator.connection.saveData; // The reader wants few pictures.
    const DRAW = 800, MOVE = 900, SHINE = 1500; // How long a line, a change of the view and a light along a line take, in milliseconds.
    const HEAD = 72;                            // The header of the site covers the top of the screen.
    const ALL = -1;                             // No film is open.

    function clamp(value, low, high) { return Math.max(low, Math.min(high, value)); }
    function soft(t) { return t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2; }
    function make(tag, name, text) {
        const element = document.createElement(tag);
        if (name) element.className = name.replace(/(^| )(?!is-)/g, '$1lunara-debrief-walk-');
        if (text) element.textContent = text;
        return element;
    }
    /** The parts of a note that can stand alone: its sentences, and the parts of a sentence between semicolons. */
    function sentences(text) { return text.match(/\S.*?(?:[.!?;][”’"']?(?=\s|$)|$)/g) || [text]; }
    function shut(text) { return text.replace(/;$/, ' …'); }
    function shape(name) { return document.createElementNS('http://www.w3.org/2000/svg', name); }
    function between(a, b, t) {
        const now = {};
        Object.keys(b).forEach(function (key) { now[key] = a[key] + (b[key] - a[key]) * t; });
        return now;
    }
    /** Titles without accents, marks and "The", so that a reader finds a film with a plain keyboard. */
    function plain(text) { return text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^\p{L}\d]+/gu, ' ').trim().replace(/^(the|a|an) (?=.)/, ''); }

    function mount(root, context, data) {
        const films = data.films, find = function (name) { return root.querySelector('.lunara-debrief-walk-' + name); };
        const stage = find('stage'), head = root.querySelector('h2'), play = find('play'), field = find('find'), row = find('row'), offered = Array.from(row.children);
        const known = Object.keys(films).filter(function (key) { return films[key].k; }).map(function (key) { return { key: key, name: plain(films[key].t) }; });

        let center, start, rows = [];            // The first film, and the three beside it.
        let mode = ALL, told = false;            // Which film is open, and whether each one had its turn.
        let now, aim, from = null;               // Where everything stands, where it goes, and where it came from.
        let auto = !calm.matches && !spare, stays = false, held = false, seen = false, busy = false, timer = null, turn = 0, beam = 0;

        /* ---------------------------------------------------------- Pictures ---- */

        const sharp = window.matchMedia('(min-width: 1921px)').matches ? 1920 : 1280;
        function address(picture, width) { return (picture[0] === '/' ? data.picture.replace('%s', picture) : picture).replace(/([?&]w=)\d+/, '$1' + width); }
        function image(name, picture, width) {
            const element = make('img', name);
            element.alt = '';
            element.decoding = 'async';
            element.onerror = function () { element.style.visibility = 'hidden'; };
            element.src = address(picture, width);
            return element;
        }
        /** The scene of a film, and its poster. A film without a scene stands in the colors of its poster. */
        function frame(key, tag) {
            const film = films[key], element = make(tag, 'film');
            if (film.p || film.c) element.append(film.p ? image('scene', film.p, sharp) : image('scene is-soft', film.c, 80));
            if (film.c) element.append(image('poster', film.c, 480));
            return element;
        }
        const pictures = new Map();
        /** The pictures of a review, or a wait of 2.5 seconds: a slow line does not stop the scene. */
        function ready(key) {
            const all = [key].concat(films[key].k.map(function (one) { return one[0]; })).flatMap(function (one) { return [films[one].p && address(films[one].p, sharp), films[one].c && address(films[one].c, 480)]; }).filter(Boolean);
            return Promise.race([Promise.all(all.map(function (src) {
                if (!pictures.has(src)) {
                    const one = new Image();
                    one.src = src;
                    pictures.set(src, one.decode().catch(function () {}));
                }
                return pictures.get(src);
            })), new Promise(function (go) { context.timeout(go, 2500); })]);
        }
        /** Lay a scene into its box, with its best point in the middle of the part that the poster leaves free. */
        function lay(element, box, card, at) {
            const scene = element.firstElementChild, poster = element.querySelector('.lunara-debrief-walk-poster');
            element.style.transform = 'translate(' + box.x + 'px,' + box.y + 'px)';
            element.style.width = box.w + 'px';
            element.style.height = box.h + 'px';
            if (scene && scene !== poster) {
                const room = box.w - card.off, width = Math.max(room, box.h * 16 / 9), height = width * 9 / 16;
                scene.style.width = width + 'px';
                scene.style.height = height + 'px';
                scene.style.transform = 'translate(' + (card.off + clamp(room / 2 + (card.w - card.off) / 2 - at[0] * width, room - width, 0)) + 'px,' + clamp(box.h / 2 - at[1] * height, box.h - height, 0) + 'px)';
            }
            if (poster) {
                poster.style.transform = 'translate(' + card.x + 'px,' + card.y + 'px)';
                poster.style.width = card.w + 'px';
                poster.style.height = card.w * 1.5 + 'px';
            }
        }
        function point(key) { return films[key].at || [0.5, 0.5]; }

        /* ---------------------------------------------------------- Words ---- */

        function link(text, href, leaves) {
            const element = make('a', 'read', text);
            element.href = href;
            if (leaves) { element.target = '_blank'; element.rel = 'noopener noreferrer'; }
            return element;
        }
        function title(film) {
            const element = make('h3', 'title', film.t);
            if (film.y) element.append(' ', make('span', 'year', String(film.y)));
            return element;
        }
        function opening(key) {
            const film = films[key], element = frame(key, 'div'), say = make('div', 'say');
            element.classList.add('is-start', 'is-lit');
            say.append(make('p', 'why', 'You saw'), title(film));
            if (film.s) {
                const score = make('p', 'score'), stars = make('span', 'stars');
                stars.setAttribute('role', 'img');
                stars.setAttribute('aria-label', film.s + ' out of 5 stars');
                stars.style.setProperty('--score', film.s);
                score.append(stars, ' from Lunara Film');
                say.append(score);
            }
            say.append(make('p', 'take', film.h), link('Read the review', film.u));
            element.append(say);
            context.on(element, 'click', function (event) { if (!event.target.closest('a') && mode !== ALL) pick(ALL); });
            return element;
        }
        function companion(one, k) {
            const key = one[0], film = films[key], far = film.y && films[center].y ? film.y - films[center].y : null;
            const element = frame(key, 'button'), text = make('div', 'text'), first = make('p', 'first', shut(sentences(one[1])[0])), note = make('div', 'note'), words = make('p', '', one[1]), ways = make('p', 'ways'), pill = make('span', 'pill', one[2]);
            element.type = 'button';
            element.setAttribute('aria-label', one[2] + ': ' + film.t);
            element.setAttribute('aria-expanded', 'false');
            text.append(make('p', 'why', one[2]), make('h3', 'title', film.t));
            const years = far === null || k < 2 ? '' : far ? Math.abs(far) + (Math.abs(far) > 1 ? ' years ' : ' year ') + (far < 0 ? 'earlier' : 'later') : 'the same year';
            if (one[3] || years) {
                const who = make('p', one[3] ? 'who' : 'who is-years', one[3]);
                if (years) who.append(make('span', 'years', (one[3] ? ', ' : '') + years));
                text.append(who);
            }
            text.append(make('p', 'role', (film.y ? film.y + ' · ' : '') + data.roles[k]));
            if (film.k) {
                const go = make('button', 'go', 'What goes with it?');
                go.type = 'button';
                context.on(go, 'click', function () { take(key, k); });
                ways.append(go);
            }
            if (film.u) ways.append(link(film.m === 2 ? 'The film on IMDb' : film.m ? 'About the film' : 'Read the review', film.u, film.m === 2));
            note.append(words, ways);
            pill.setAttribute('aria-hidden', 'true');
            [element, text, first].forEach(function (node) { context.on(node, 'click', function () { pick(mode === k ? ALL : k); }); });
            const glow = shape('path'), line = shape('path'), dot = shape('circle');
            [glow, line].forEach(function (path) { path.setAttribute('pathLength', '1'); });
            glow.setAttribute('class', 'is-glow');
            dot.setAttribute('r', '5');
            return { key: key, drawn: 0, element: element, text: text, first: first, note: note, words: words, whole: one[1], pill: pill, glow: glow, line: line, dot: dot };
        }

        /* ---------------------------------------------------------- Where everything stands ---- */

        function high(node, width) { node.style.width = width + 'px'; return node.offsetHeight; }
        /**
         * Long notes get smaller, and then their picture gives them some of its room. The few that are still too long for
         * a small screen end after a whole sentence: the review has all of it. The answer is what the picture gives.
         */
        function fit(one, width, room, more) {
            const parts = sentences(one.whole);
            one.words.textContent = one.whole;
            one.note.classList.remove('is-tight');
            if (high(one.note, width) <= room) return 0;
            one.note.classList.add('is-tight');
            while (high(one.note, width) > room + more && parts.length > 1) { parts.pop(); one.words.textContent = shut(parts.join(' ')); }
            return clamp(one.note.offsetHeight - room, 0, more);
        }
        /** The poster at the full height of its box, or as a card that lies on the scene. */
        function side(height) { return { x: 0, y: 0, w: height / 1.5, off: height / 1.5 }; }
        function inset(height, width) { return { x: 14, y: height - 14 - width * 1.5, w: width, off: 0 }; }

        /** The first film leaves out its headline, and then a part of the size of its title, before its words leave the picture. */
        function speak(width, room) {
            const say = start.querySelector('.lunara-debrief-walk-say');
            say.style.width = width + 'px';
            start.classList.remove('is-short', 'is-tight');
            ['is-short', 'is-tight'].forEach(function (name) { if (say.offsetHeight > room) start.classList.add(name); });
            say.style.width = '';
        }
        /** The words beside a film. A long title gets smaller before it is higher than its film. */
        function words(one, width, room) {
            one.text.classList.remove('is-tight', 'is-short', 'is-least');
            ['is-tight', 'is-short', 'is-least'].forEach(function (name) { if (high(one.text, width) > room) one.text.classList.add(name); });
            return high(one.text, width);
        }

        function plan(which) {
            const W = stage.clientWidth, H = stage.clientHeight, whole = which === ALL, all = { rows: [] };
            root.dataset.open = whole ? '' : which;
            rows.forEach(function (one, k) { one.text.classList.toggle('is-brief', !whole && k !== which); });
            start.classList.toggle('is-small', !whole);
            if (broad.matches) {
                const low = H < 480, gap = clamp(H * 0.031, 10, 34), width = W * (low ? whole ? 0.27 : 0.14 : whole ? 0.34 : 0.25), word = Math.max.apply(null, rows.map(function (one) { return one.pill.offsetWidth; }));
                const bridge = Math.max(word + 32, clamp(W * 0.145, 0, 320)), x = width + bridge, rest = W - x, brief = low ? 44 : H * 0.163;
                const open = whole ? 0 : H - 2 * brief - 2 * gap;
                let y = 0;
                all.start = { x: 0, y: 0, w: width, h: H };
                all.card = low ? { x: 12, y: 12, w: whole ? 84 : 56, off: 0 } : inset(H, Math.min(width * (whole ? 0.29 : 0.27), 230));
                all.say = { x: low ? 0 : all.card.x + all.card.w };
                speak(width - all.say.x, low ? H - all.card.y - all.card.w * 1.5 - 6 : H * 0.6);
                rows.forEach(function (one, k) {
                    const on = k === which, h = whole ? (H - 2 * gap) / 3 : on ? open : brief;
                    const w = on ? Math.min(open * 1.15, rest * (low ? 0.25 : 0.54)) : h / 1.5 + Math.min(h * 1.1, rest * (low ? 0.24 : 0.36)), left = x + w + 22, room = W - left, text = words(one, room, h);
                    if (on) fit(one, room, h - text - 8, 0);
                    const under = on ? high(one.note, room) + 8 : whole ? high(one.first, room) + 8 : 0, first = whole && text + under <= h, top = y + Math.max(0, (h - text - (on || first ? under : 0)) / 2);
                    all.rows.push({ box: { x: x, y: y, w: w, h: h }, card: on ? inset(h, Math.min(230, h * (low ? 0.4 : 0.32))) : side(h), text: { x: left, y: top }, under: { x: left, y: top + text + 8 }, first: first });
                    y += h + gap;
                });
            } else {
                const trunk = 30, inner = W - trunk, each = Math.min((H - 50) * 0.2, inner * 0.312, 170), brief = 44, small = 62;
                let open = clamp(inner * 0.27, 92, 260);
                const text = whole ? 0 : high(rows[which].text, inner);
                if (!whole) open -= fit(rows[which], inner, H - small - 50 - 2 * brief - open - 12 - text, open - 64);
                if (!whole) open = Math.max(open, Math.min(inner * 0.56, H - small - 50 - 2 * brief - 12 - text - rows[which].note.offsetHeight)); // A short note leaves room for its scene.
                const sum = 50 + (whole ? 3 * each : 2 * brief + open + 12 + text + rows[which].note.offsetHeight), top = clamp(H - sum, small, H - 50 - 3 * each);
                let y = top + 22;
                all.start = { x: 0, y: 0, w: W, h: top };
                all.card = top > W * 0.72 ? inset(top, W * 0.36) : side(top); // On a tall phone the scene goes over the full width.
                all.say = { x: all.card.x + all.card.w };
                start.classList.toggle('is-small', !whole && top < 190);
                speak(W - all.say.x, top - 8);
                rows.forEach(function (one, k) {
                    const on = k === which, h = whole ? each : on ? open : brief, w = on ? inner : h * 1.52, left = on ? trunk : trunk + w + 13, tall = on ? text : words(one, W - left, h + 8);
                    all.rows.push({ box: { x: trunk, y: y, w: w, h: h }, card: side(h), text: { x: left, y: on ? y + h + 7 : y + (h - tall) / 2 }, under: { x: trunk, y: y + h + 12 + text }, first: false });
                    y += (on ? h + 12 + text + one.note.offsetHeight : h) + 14;
                });
            }
            return all;
        }

        function draw(t) {
            const e = soft(t === undefined ? 1 : t), blend = function (a, b) { return from ? between(a, b, e) : b; };
            now = {
                start: blend(from && from.start, aim.start), card: blend(from && from.card, aim.card), say: blend(from && from.say, aim.say),
                rows: aim.rows.map(function (one, k) {
                    const old = from && from.rows[k];
                    return { box: blend(old && old.box, one.box), card: blend(old && old.card, one.card), text: blend(old && old.text, one.text), under: one.under, first: one.first };
                })
            };
            lay(start, now.start, now.card, point(center));
            start.style.setProperty('--say', now.say.x + 'px');
            rows.forEach(function (one, k) {
                const at = now.rows[k], box = at.box, middle = box.y + box.h / 2;
                lay(one.element, box, at.card, point(one.key));
                one.text.style.transform = 'translate(' + at.text.x + 'px,' + at.text.y + 'px)';
                [[one.first, at.first], [one.note, mode === k]].forEach(function (pair) { if (pair[1]) pair[0].style.transform = 'translate(' + at.under.x + 'px,' + at.under.y + 'px)'; });
                let path;
                if (broad.matches) {
                    const x = now.start.w, y = now.start.h * (0.5 + (k - 1) * 0.2), bend = (box.x - x) / 2;
                    path = 'M' + x + ',' + y + 'C' + (x + bend) + ',' + y + ' ' + (box.x - bend) + ',' + middle + ' ' + box.x + ',' + middle;
                } else path = 'M11,' + now.start.h + 'V' + (middle - 14) + 'Q11,' + middle + ' 25,' + middle + 'H' + box.x;
                [one.glow, one.line].forEach(function (line) {
                    line.setAttribute('d', path);
                    line.style.strokeDashoffset = 1 - one.drawn;
                    line.style.visibility = one.drawn ? 'visible' : 'hidden';
                });
                const light = one.drawn > 0 && one.drawn < 1 ? one.drawn : mode === k ? beam : 0;
                one.dot.style.visibility = light ? 'visible' : 'hidden';
                if (light) {
                    const spot = one.line.getPointAtLength(one.line.getTotalLength() * light);
                    one.dot.setAttribute('cx', spot.x);
                    one.dot.setAttribute('cy', spot.y);
                }
                if (broad.matches) one.pill.style.transform = 'translate(' + (now.start.w + box.x) / 2 + 'px,' + (now.start.h * (0.5 + (k - 1) * 0.2) + middle) / 2 + 'px) translate(-50%,-50%)';
            });
        }

        /** What the reader sees of each film. */
        function show() {
            rows.forEach(function (one, k) {
                const lit = one.drawn >= 1, on = mode === k;
                one.element.classList.toggle('is-lit', lit && (on || mode === ALL));
                one.element.classList.toggle('is-dim', lit && !on && mode !== ALL);
                one.element.setAttribute('aria-expanded', String(on));
                one.text.classList.toggle('is-on', one.drawn > 0.55);
                one.pill.classList.toggle('is-on', one.drawn > 0.55);
                one.pill.classList.toggle('is-open', on);
                one.first.classList.toggle('is-on', lit && mode === ALL && aim.rows[k].first);
                one.note.classList.toggle('is-on', lit && on);
                [one.glow, one.line].forEach(function (line) { line.classList.toggle('is-dim', mode !== ALL && !on); });
            });
        }

        /** One movement at a time. A new one takes over from where the last one was. */
        function glide(length, step, done) {
            const mine = ++turn, begin = performance.now();
            const tick = function (at) {
                if (mine !== turn) return;
                const t = calm.matches ? 1 : clamp((at - begin) / length, 0, 1);
                step(t);
                if (t < 1) context.frame(tick); else if (done) done();
            };
            context.frame(tick);
        }
        function shine(times) {
            if (calm.matches) return;
            glide(SHINE, function (t) { beam = t; draw(); }, function () { beam = 0; draw(); if (times > 1) shine(times - 1); });
        }
        function open(which) {
            from = now;
            beam = 0;
            mode = which;
            aim = plan(which);
            show();
            glide(MOVE, draw, function () { from = null; draw(); if (which !== ALL) shine(2); });
        }
        function measure() {
            if (!rows.length || busy) return;
            ask();
            aim = plan(mode);
            show();
            if (!from) draw();
        }
        /** The question keeps its height, so that nothing below it moves when the film changes. */
        function ask() {
            const room = Math.ceil(parseFloat(getComputedStyle(head).minHeight));
            for (let size = 1; size > 0.4; size -= 0.04) {
                head.style.setProperty('--fit', size);
                head.classList.toggle('is-long', size < 0.88); // On a phone the 2 sentences then stand in one line after another.
                if (head.offsetHeight <= room) break;
            }
        }

        /* ---------------------------------------------------------- By itself ---- */

        function waits() { return rows.findIndex(function (one) { return one.drawn < 1; }); }
        function next(delay) {
            window.clearTimeout(timer);
            // The lines always come. After that the scene goes on only while nobody touches it.
            if (seen && !document.hidden && !busy && ((auto && !held) || waits() > -1)) timer = context.timeout(onward, delay);
        }
        function onward() {
            const k = waits();
            if (k > -1) {
                const was = rows[k].drawn;
                glide(DRAW, function (t) {
                    const before = rows[k].drawn;
                    rows[k].drawn = t < 1 ? was + (1 - was) * soft(t) : 1;
                    if (before <= 0.55 && rows[k].drawn > 0.55) show();
                    draw();
                }, function () { show(); next(k === 2 ? 4200 : 330); });
            } else if (!told && mode < 2) {
                open(mode + 1);
                next(MOVE + clamp(2600 + films[center].k[mode][1].length * 42, 6000, 16000));
            } else if (mode !== ALL) {
                told = true;
                open(ALL);
                next(MOVE + 3500);
            } else if (stays) stop(); // The reader chose this film.
            else change(data.first[(data.first.indexOf(center) + 1) % data.first.length]);
        }
        function label() { play.textContent = auto ? 'Pause' : 'Play'; }
        function stop() { auto = false; label(); next(0); }
        context.on(play, 'click', function () {
            auto = !auto;
            held = false;
            if (auto && mode === ALL) told = false;
            label();
            next(300);
        });

        /* ---------------------------------------------------------- The reader ---- */

        function bring(top, bottom) {
            const at = stage.getBoundingClientRect().top;
            const way = at + top < HEAD ? at + top - HEAD - 12 : at + bottom > window.innerHeight - 12 ? Math.min(at + bottom - window.innerHeight + 12, at + top - HEAD - 12) : 0;
            if (way) window.scrollBy({ top: way, behavior: calm.matches ? 'instant' : 'smooth' });
        }
        function pick(which) {
            if (busy) return;
            rows.forEach(function (one) { one.drawn = 1; });
            stop();
            open(which);
            if (which === ALL) return;
            const one = aim.rows[which];
            bring(one.box.y, Math.max(one.box.y + one.box.h, one.under.y + rows[which].note.offsetHeight));
        }
        /** The reader has seen another film. Its lines come, then its notes, and then the scene waits. */
        function take(key, k) {
            if (busy) return;
            stays = true;
            auto = !calm.matches && !spare;
            label();
            question();
            change(key, k, true);
        }
        /** The new question comes onto the screen. */
        function question() {
            const at = head.getBoundingClientRect().top;
            if (at < HEAD || at > window.innerHeight * 0.4) window.scrollBy({ top: at - HEAD - 12, behavior: calm.matches ? 'instant' : 'smooth' });
        }

        /* ---------------------------------------------------------- Another film ---- */

        /** Another film takes the first place. One of the three goes there from its own place. */
        function change(key, k, chosen) {
            const here = ready(key), flies = k === undefined ? null : rows[k], leave = function () { here.then(function () { place(key, Boolean(flies)); if (chosen) { head.focus({ preventScroll: true }); question(); } next(700); }); };
            busy = true;
            window.clearTimeout(timer);
            stage.classList.add('is-leaving');
            if (!flies) { ++turn; context.timeout(leave, calm.matches ? 0 : 420); return; }
            const a = now.rows[k], goal = plan(ALL);
            flies.element.classList.add('is-flying');
            glide(MOVE, function (t) { lay(flies.element, between(a.box, goal.start, soft(t)), between(a.card, goal.card, soft(t)), point(key)); }, leave);
        }
        function place(key, lands) {
            const wires = shape('svg');
            ++turn;
            center = key;
            mode = ALL;
            told = false;
            from = null;
            beam = 0;
            start = opening(key);
            rows = films[key].k.map(companion);
            wires.setAttribute('class', 'lunara-debrief-walk-wires');
            wires.setAttribute('aria-hidden', 'true');
            rows.forEach(function (one) { wires.append(one.glow, one.line, one.dot); });
            stage.replaceChildren(start, wires);
            rows.forEach(function (one) { stage.append(one.element, one.text, one.first, one.note, one.pill); });
            head.firstElementChild.textContent = 'Seen ' + films[key].t.replace(/\?+$/, '') + '?';
            row.querySelectorAll('a').forEach(function (one) { one.toggleAttribute('aria-current', one.dataset.film === key); });
            busy = false;
            measure();
            draw();
            stage.classList.add('is-new');
            stage.classList.toggle('is-landing', lands);
            stage.classList.remove('is-leaving');
            void stage.offsetHeight; // The new films start dark, and then come in.
            stage.classList.remove('is-new');
        }

        /* ---------------------------------------------------------- The row of films ---- */

        function offer(key) {
            const item = make('li'), to = make('a'), box = make('span'), film = films[key];
            to.href = film.u;
            to.dataset.film = key;
            to.toggleAttribute('aria-current', key === center);
            if (film.c) box.append(image('', film.c, 320));
            to.append(box, make('b', '', film.t));
            item.append(to);
            return item;
        }
        function matches() {
            const words = plain(field.value);
            const rank = function (one) { return one.name.startsWith(words) ? 0 : (' ' + one.name).includes(' ' + words) ? 1 : one.name.includes(words) ? 2 : 3; };
            return known.map(function (one) { return { key: one.key, name: one.name, rank: rank(one) }; }).filter(function (one) { return one.rank < 3; }).sort(function (a, b) { return a.rank - b.rank || a.name.localeCompare(b.name); });
        }
        context.on(field, 'input', function () {
            const found = plain(field.value) ? matches().slice(0, 10).map(function (one) { return offer(one.key); }) : offered;
            row.replaceChildren.apply(row, found.length ? found : [make('li', 'none', 'Lunara Film has no review of that film yet.')]);
            row.scrollLeft = 0;
        });
        context.on(field, 'keydown', function (event) {
            if (event.key !== 'Enter') return;
            event.preventDefault();
            const best = plain(field.value) ? matches()[0] : null;
            if (best) { field.blur(); take(best.key); }
        });
        context.on(row, 'click', function (event) {
            const to = event.target.closest('a');
            if (!to || event.metaKey || event.ctrlKey || event.shiftKey || event.button) return;
            event.preventDefault();
            take(to.dataset.film);
        });

        /* ---------------------------------------------------------- When it runs ---- */

        // The mouse on the scene means that somebody reads.
        context.on(stage, 'pointerenter', function (event) { if (event.pointerType === 'mouse') { held = true; next(0); } });
        context.on(stage, 'pointerleave', function (event) { if (event.pointerType === 'mouse') { held = false; next(2500); } });
        context.observe(new ResizeObserver(function () { context.frame(measure); })).observe(stage);
        context.observe(new IntersectionObserver(function (entries) {
            const is = entries[entries.length - 1].intersectionRatio > 0.38;
            if (is === seen) return;
            seen = is;
            if (seen) ready(center).then(function () { next(500); }); else next(0);
        }, { threshold: 0.4 })).observe(stage);
        context.on(document, 'visibilitychange', function () { next(2500); });
        document.fonts.ready.then(function () { if (!context.signal.aborted) measure(); });

        root.classList.add('is-live');
        place(films[root.dataset.start] && films[root.dataset.start].k ? root.dataset.start : data.first[0], true);
        if (calm.matches) { rows.forEach(function (one) { one.drawn = 1; }); show(); draw(); }
        label();
    }

    window.LunaraApp.register('debrief-walk', function (page, context) {
        page.querySelectorAll('[data-lunara-debrief-walk]').forEach(function (root) {
            // The list of all Debriefs comes when the reader comes near. Without it the first film stands there with its link.
            const near = context.observe(new IntersectionObserver(async function (entries) {
                if (!entries.some(function (entry) { return entry.isIntersecting; })) return;
                near.disconnect();
                const answer = await window.fetch(root.dataset.lunaraDebriefWalk, { signal: context.signal }).then(function (found) { return found.ok ? found.json() : null; }).catch(function () { return null; });
                if (answer && answer.first && !context.signal.aborted) mount(root, context, answer);
            }, { rootMargin: '100% 0px' }));
            near.observe(root);
        });
    });
}());
