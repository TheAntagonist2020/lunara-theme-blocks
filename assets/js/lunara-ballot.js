/*
 * The ballot: a reader marks a winner in each race, and sees the call of Lunara
 * Film after each mark.
 *
 * The page prints all races with their names, and the sheet with all calls. This
 * script shows one race at a time, and hangs the poster of its film above each name.
 * After a mark, all other posters leave, the one of the reader and the one of the call
 * come together, and the picture of the call opens behind them like the aperture in the
 * sign of Lunara Film. Then the next race comes. At the end the sheet shows where both
 * agree.
 *
 * The marks stay in this browser. A ballot that a friend sent is in the address:
 * the letter of the names, and then the place of the marked name in each race.
 *
 * When the show begins, the marks are final. The page asks for the winners every
 * 20 seconds. The newest one takes the large tile, and both ballots score.
 */
(function () {
    'use strict';

    if (!window.LunaraApp) return;

    const STORE = 'lunara-ballot'; // The year, the letter of the names, the mark of each race, and the ballot of a friend.
    const RECORD = 11;             // The most Oscars that one film ever won.
    const LIVE = 12 * 36e5;        // For how long after the start of the show new winners can come, in milliseconds.
    const PLACES = '0123456789abcdefghijklmnopqrstuvwxyz';
    const TMDB = 'https://image.tmdb.org/t/p/w';
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)');

    /** What this browser keeps for a show. A private window keeps nothing. */
    function recall(year) {
        try {
            const kept = JSON.parse(window.localStorage.getItem(STORE));
            return kept && kept.year === year && kept.marks ? kept : { marks: {} };
        } catch (error) { return { marks: {} }; }
    }

    function make(tag, name, words) {
        const element = document.createElement(tag);
        if (name) element.className = 'lunara-ballot-' + name;
        if (words !== undefined) element.textContent = words;
        return element;
    }

    function button(name, words) {
        const element = make('button', name, words);
        element.type = 'button';
        return element;
    }

    /** A mark as a pen makes it: down, and then up past the edge of the box. */
    function pen() {
        const drawing = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        const line = drawing.appendChild(document.createElementNS('http://www.w3.org/2000/svg', 'path'));
        drawing.setAttribute('viewBox', '0 0 34 30');
        drawing.setAttribute('aria-hidden', 'true');
        drawing.classList.add('lunara-ballot-pen');
        line.setAttribute('d', 'M3.5 14.5C6.2 17 8.6 20.4 10.4 25.4C14.6 15.6 21.6 7.4 31 2.4');
        line.setAttribute('pathLength', '1');
        return drawing;
    }

    /** Five blades that open around a point: the shapes from closed to as wide as the stage. */
    function aperture(x, y, reach) {
        return [0, 0.06, 0.2, 0.42, 0.7, 1].map(function (part) {
            const points = [0, 1, 2, 3, 4].map(function (blade) {
                const turn = (blade * 72 - 90 - (1 - part) * 100) * Math.PI / 180;
                return (x + Math.cos(turn) * reach * part).toFixed(1) + 'px ' + (y + Math.sin(turn) * reach * part).toFixed(1) + 'px';
            });
            return { clipPath: 'polygon(' + points.join(', ') + ')' };
        });
    }

    function mount(root, context) {
        const part = function (name) { return root.querySelector('.lunara-ballot-' + name); };
        const stage = part('stage'), sheet = part('sheet'), copy = part('copy'), days = part('days'), inner = part('inner');
        let facts;
        try { facts = JSON.parse(root.dataset.lunaraBallot); } catch (error) { return; }

        const races = Array.from(stage.querySelectorAll('.lunara-ballot-race'), function (element, n) {
            const names = Array.from(element.querySelectorAll('button')), tile = sheet.querySelector('[data-race="' + element.dataset.race + '"]');
            const lines = {}, door = button('door');
            ['race', 'name', 'film', 'right', 'house', 'note'].forEach(function (name) {
                lines[name] = tile.querySelector('.lunara-ballot-tile-' + name) || tile.insertBefore(make('p', 'tile-' + name), tile.querySelector('.lunara-ballot-tile-note'));
            });
            tile.append(door);
            context.on(door, 'click', function (event) { look(n, !event.detail); });
            return {
                slug: element.dataset.race,
                place: Number(element.dataset.place),
                title: element.querySelector('.lunara-ballot-race-name'),
                element: element,
                names: names,
                call: names[Number(element.dataset.call)],
                tile: tile,
                door: door,
                lines: lines,
                image: tile.querySelector('img'),
                short: lines.race.textContent,
                said: lines.name.textContent, // The call can name one of two people who stand for a film.
                film: lines.film.textContent,
                note: lines.note.textContent
            };
        });

        const ground = make('div', 'ground'), told = make('div', 'told'), foot = make('div', 'foot');
        const back = button('back'), next = button('next'), marks = make('ol', 'marks'), spoken = document.createElement('p');
        const result = make('div', 'result'), score = make('p', 'score'), verdict = make('p', 'verdict'), wins = make('p', 'wins');
        const ways = make('div', 'ways'), open = button('open', 'See your ballot'), share = button('share', 'Send to a friend'), again = button('again', 'Start again');
        const kept = recall(facts.year), marked = {}; // Race => key of the name.
        const sizes = races.map(function (race) { return Array.from(race.tile.classList).filter(function (name) { return /^is-(large|wide)/.test(name); }); });
        const wide = races[0].image ? races[0].image.sizes : ''; // How wide the picture on the large tile is.
        let letter = '';        // The ballot of a friend, as in an address.
        let friend = null;      // The marks in it.
        let at = 0;             // The race on the stage.
        let phase = 'ask';      // 'ask', 'mark' for a moment, 'told' with the call beside the mark, or 'sheet'.
        let single = false;     // Whether the reader opened this race from the sheet.
        let near = false;       // Whether the section is near the screen. Before that, no picture loads.
        let seen = false;       // Whether the stage came on the screen.
        let final = false;      // Whether the show began.
        let asked = false;      // Whether the site told the winners to this page.
        let spot = '';          // Where the mouse was last.
        let view = null;        // The picture on the stage.
        let lit = null;         // The poster that gives the stage its light,
        let glow = null;        // and that light.
        let winners = facts.winners;

        const locked = function () { return Date.now() >= facts.opens * 1000; };
        const nameOf = function (race, key) { return key ? race.names.find(function (name) { return name.dataset.key === key; }) : undefined; };
        const first = function (name) { return name.querySelector('b').textContent; };
        const second = function (name) { const film = name.querySelector('i'); return film ? film.textContent : ''; };
        const filmOf = function (name) { return second(name) || first(name); };
        /** The key of a name before the site knew the number of its film: the title, and the person. */
        const early = function (name) { return filmOf(name).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') + name.dataset.key.replace(/^[^:]*/, ''); };
        const later = function (work, time) { return context.timeout(work, calm.matches ? 0 : time); };

        function keep() {
            try { window.localStorage.setItem(STORE, JSON.stringify({ year: facts.year, letter: facts.letter, marks: marked, friend: letter })); } catch (error) { /* See recall. */ }
        }

        /** In how many races two ballots have the same name. */
        function same(one, other) {
            return races.filter(function (race) { return one(race) && one(race) === other(race); }).length;
        }
        const mine = function (race) { return marked[race.slug]; };
        const house = function (race) { return race.call.dataset.key; };
        const theirs = function (race) { return friend && friend[race.slug]; };

        /* ---- The pictures -------------------------------------------------- */

        /** A picture whose file does not come leaves the page. */
        function leaves(image) {
            image.onerror = function () { image.remove(); };
            return image;
        }
        races.forEach(function (race) { if (race.image) leaves(race.image); });

        /** A picture without its file yet. */
        function blank() {
            const image = leaves(new Image());
            image.alt = '';
            image.decoding = 'async';
            return image;
        }

        /**
         * The picture of a film: a wide one, its poster, or the one of a call.
         *
         * @param {string} key   Key of a name, which begins with its film.
         * @param {string} sizes How wide it is on the page.
         * @return {HTMLImageElement|null} Null for a film without a picture.
         */
        function picture(key, sizes) {
            const film = key.split(':')[0], path = facts.stills[film], image = blank();
            if (!path) return null;
            const own = path.charAt(0) !== '/';
            image.loading = 'lazy';
            if (facts.tall.includes(film)) image.className = 'is-tall';
            if (!own) {
                image.sizes = sizes;
                image.srcset = [300, 780, 1280].map(function (size) { return TMDB + size + path + ' ' + size + 'w'; }).join(', ');
            }
            image.src = own ? path : TMDB + 780 + path;
            return image;
        }

        /**
         * The poster of a film, complete. A film without one shows the middle of its wide picture
         * in the same shape.
         *
         * @param {string} key  Key of a name, which begins with its film.
         * @param {string} wide How wide it is on the page, as one length.
         * @return {HTMLImageElement|null} Null for a film without any picture.
         */
        function poster(key, wide) {
            const film = key.split(':')[0], path = (facts.posters || {})[film], image = path ? blank() : picture(key, 'calc(2.7 * ' + wide + ')');
            if (image) image.loading = 'eager'; // The race is near the screen, and one swipe brings its last poster.
            if (!path) return image;
            image.className = 'is-poster';
            image.sizes = wide;
            image.srcset = Array.isArray(path) ? path[1] : [185, 342, 500, 780].map(function (size) { return TMDB + size + path + ' ' + size + 'w'; }).join(', ');
            image.src = Array.isArray(path) ? path[0] : TMDB + 342 + path;
            return image;
        }

        /** A picture for the ground. */
        function frame(image) {
            const layer = make('div', 'picture');
            layer.append(image);
            return layer;
        }

        /** What a race shows: the poster of each name, and after the mark the picture of the call. */
        function prepare(race) {
            if (race.ready || !near) return;
            race.ready = true;
            race.names.forEach(function (name) {
                const image = poster(name.dataset.key, 'max(120px, 17vw)');
                if (!image) return;
                image.onload = function () { image.classList.add('is-here'); };
                name.before(image);
            });
            if (!race.image) return;
            const image = blank();
            image.className = race.image.className;
            if (race.image.srcset) {
                image.sizes = '(min-width: 600px) 72vw, 100vw';
                image.srcset = race.image.srcset;
            }
            image.src = race.image.src;
            race.picture = frame(image);
        }

        /** Something on the ground leaves, and then goes. */
        function dim(layer) {
            if (!layer) return;
            layer.classList.remove('is-on');
            context.timeout(function () { if (!layer.classList.contains('is-on')) layer.remove(); }, 900);
        }

        function light(layer) {
            ground.append(layer);
            context.frame(function () { layer.classList.add('is-on'); });
        }

        /** A poster gives its light to the stage behind it: a soft copy, 8 times smaller than it looks. */
        function warm(film) {
            const image = film && film.querySelector('img.is-here');
            if (image === lit) return;
            lit = image;
            dim(glow);
            glow = image ? make('div', 'light') : null;
            if (!glow) return;
            const all = ground.getBoundingClientRect(), box = film.getBoundingClientRect(), wide = image.offsetWidth, high = image.offsetHeight, layer = glow;
            const copy = layer.appendChild(new Image());
            layer.style.width = wide * 2.6 / 8 + 'px';
            layer.style.height = high * 2 / 8 + 'px';
            layer.style.left = box.left - all.left + wide / 2 - wide * 1.3 / 8 + 'px';
            layer.style.top = box.top - all.top + high / 2 - high / 8 + 'px';
            copy.alt = '';
            copy.src = image.currentSrc || image.src;
            ground.prepend(layer);
            context.frame(function () { context.frame(function () { if (glow === layer) layer.classList.add('is-on'); }); });
        }

        /** The race on the stage gets its pictures, and then the one that comes after it. */
        function dress() {
            const race = races[at], after = races[free(at)];
            prepare(race);
            if (after) prepare(after);
            dim(view);
            view = null;
            warm(null);
        }

        /* ---- One race ------------------------------------------------------ */

        /** The next race without a mark after this one, or -1. */
        function free(from) {
            return races.findIndex(function (race, n) { return n > from && !mine(race); });
        }

        /** The names come one after the other, when a reader can see them. */
        function enter() {
            context.frame(function () { context.frame(function () { if (seen) races[at].element.classList.add('is-in'); }); });
        }

        /** The top of the section, when it is above the screen. */
        function rise(behavior) {
            if (root.getBoundingClientRect().top < 0) root.scrollIntoView({ block: 'start', behavior: calm.matches ? 'instant' : behavior });
        }

        function count() {
            Array.from(marks.children).forEach(function (mark, n) {
                const key = mine(races[n]);
                mark.className = (n === at ? 'is-now ' : '') + (key ? (key === house(races[n]) ? 'is-same' : 'is-own') : '');
            });
        }

        function clear() {
            root.classList.remove('is-told', 'is-marked', 'is-leaving', 'is-running', 'is-held', 'is-tight', 'is-sheet', 'is-short');
        }

        /** Put a race on the stage. */
        function ask(n, byKey) {
            const race = races[n], key = mine(race);
            clear();
            at = n;
            phase = 'ask';
            copy.hidden = false;
            stage.hidden = false;
            sheet.hidden = result.hidden = true;
            races.forEach(function (one) { one.element.classList.toggle('is-open', one === race); });
            race.element.classList.remove('is-in');
            race.names.forEach(function (name) {
                const own = name.dataset.key === key, drawing = name.querySelector('.lunara-ballot-pen');
                name.classList.remove('is-mark', 'is-call');
                name.parentNode.classList.remove('is-out');
                name.setAttribute('aria-pressed', String(own));
                if (drawing) drawing.remove();
                if (own) name.querySelector('b').append(pen());
            });
            enter();
            back.hidden = !n && !single;
            back.textContent = single ? 'Your ballot' : 'Back';
            next.hidden = single;
            next.textContent = key ? 'Next' : 'Skip';
            dress();
            count();
            if (byKey) race.title.focus({ preventScroll: true });
        }

        function choose(name, byKey) {
            const race = races[at];
            if (phase !== 'ask') return;
            if (locked()) {
                lock();
                return;
            }
            phase = 'mark';
            race.names.forEach(function (one) {
                const drawing = one.querySelector('.lunara-ballot-pen');
                one.setAttribute('aria-pressed', String(one === name));
                if (drawing) drawing.remove();
            });
            name.querySelector('b').append(pen());
            name.classList.add('is-mark');
            marked[race.slug] = name.dataset.key;
            keep();
            count();
            root.classList.add('is-marked');
            race.names.forEach(function (one) { one.parentNode.classList.toggle('is-out', one !== name && one !== race.call); });
            later(function () { race.call.classList.add('is-call'); }, 280);
            later(function () { tell(name, byKey, true); }, 780);
        }

        /** A name or a poster moves from its place in the list to its place after the mark. */
        function fly(from, element, size) {
            const old = from.getBoundingClientRect(), now = element.getBoundingClientRect();
            element.animate([
                { transformOrigin: '0 0', transform: 'translate(' + (old.left - now.left) + 'px, ' + (old.top - now.top) + 'px) scale(' + size(old, now) + ')' },
                { transformOrigin: '0 0', transform: 'none' }
            ], { duration: 760, fill: 'backwards', easing: 'cubic-bezier(.3, .9, .25, 1)' });
        }

        /** The card of a name moves, with its poster and its words. */
        function move(name, card) {
            const image = card.querySelector('img'), words = name.querySelector('b'), before = name.previousElementSibling;
            const type = function (element) { return parseFloat(window.getComputedStyle(element).fontSize); };
            if (image && before) {
                image.style.background = 'center / cover url("' + before.currentSrc + '")'; // Until the larger file is here.
                fly(before, image, function (old, now) { return old.width / now.width; });
            }
            fly(words, card.querySelector('b'), function (old) { return type(words) * old.height / words.offsetHeight / type(card.querySelector('b')); });
        }

        /** A name after the mark: who has it, the name, its film and the poster. */
        function side(name, who, title, film, key) {
            const element = make('div', name), words = make('div', 'words'), image = key ? poster(key, 'min(46vw, max(20vw, 250px))') : null;
            if (image) element.append(image);
            element.style.setProperty('--long', title.length);
            element.style.setProperty('--word', Math.max(...title.split(/[\s-]+/).map(function (word) { return word.length; }))); // The longest one must fit under the poster.
            words.append(make('span', 'who', who), make('b', '', title));
            if (film) words.append(make('i', '', film));
            element.append(words);
            return element;
        }

        /** The winners of a race, as names on the page. */
        function wonBy(race) {
            return (winners[race.slug] || []).map(function (key) { return nameOf(race, key); }).filter(Boolean);
        }

        /** The film of the winners, or both films after a tie. */
        function filmsBy(won) {
            return Array.from(new Set(won.map(second))).filter(Boolean).join(' and ');
        }

        /** Who has one of these names on the ballot: "You, your friend and Lunara Film". A tile has less room. */
        function who(race, names, short) {
            const all = [[mine, 'you'], [theirs, 'your friend'], [house, 'Lunara Film']].filter(function (one) { return names.includes(nameOf(race, one[0](race))); }).map(function (one) { return one[1]; });
            if (short && all.length === 3) return 'All three';
            const last = all.pop(), words = all.length ? all.join(', ') + ' and ' + last : last || '';
            return words.charAt(0).toUpperCase() + words.slice(1);
        }

        /**
         * After a mark the posters are as large as the stage allows. The words never make it higher: long ones get
         * smaller type first, and then the posters give the room that is still missing.
         */
        function fit(high) {
            const poster = told.querySelector('img'), foot = root.querySelector('.lunara-ballot-foot');
            const need = function () { return stage.offsetHeight - high; }, left = function () { return foot.offsetTop - told.offsetTop - told.offsetHeight - 12; };
            told.style.removeProperty('--fit');
            told.style.removeProperty('--more');
            root.classList.toggle('is-tight', need() > 0);
            for (let turn = 0, more = 1, tall = 0; poster && turn < 4 && need() <= 0 && left() > 8 && poster.offsetHeight !== tall; turn++) {
                tall = poster.offsetHeight;
                more *= 1 + left() / tall;
                told.style.setProperty('--more', more);
            }
            for (let turn = 0, share = 1, tall = 0; poster && turn < 4 && need() > 0 && poster.offsetHeight !== tall; turn++) {
                tall = poster.offsetHeight;
                share *= 1 - (need() + 1) / tall;
                told.style.setProperty('--fit', share);
            }
        }

        /** The mark and the call, side by side, and the picture. After the show began, the winner is first. */
        function tell(name, byKey, moving) {
            const race = races[at], agree = name === race.call, won = wonBy(race), mate = nameOf(race, theirs(race));
            const main = won.length ? side('house', 'Winner', won.map(first).join(' and '), filmsBy(won), won[0].dataset.key) : side('house', who(race, [race.call]), race.said, race.film, race.call.dataset.key);
            const sign = won.length ? null : main.querySelector('.lunara-ballot-who').insertAdjacentElement('beforebegin', make('span', 'sign'));
            const high = stage.offsetHeight;
            const others = won.length ? [[name, 'You'], [mate, 'Your friend'], [race.call, 'Lunara Film']] : mate && mate !== name && mate !== race.call ? [[mate, 'Your friend']] : [];
            told.textContent = '';
            if (name && !agree && !won.length) told.append(side('you', who(race, [name]), first(name), second(name), name.dataset.key));
            told.classList.toggle('is-one', !told.firstChild);
            told.append(main);
            others.forEach(function (one) {
                if (one[0]) told.append(make('p', won.includes(one[0]) ? 'mate is-right' : 'mate', one[1] + ': ' + (one[0] === race.call ? race.said : first(one[0]))));
            });
            told.append(make('p', 'note', race.note));
            phase = 'told';
            root.style.setProperty('--stay', 2400 + race.note.length * 32 + 'ms'); // The time to read it.
            root.classList.add('is-told', 'is-marked');
            fit(high);
            back.hidden = locked();
            back.textContent = 'Change';
            next.hidden = false;
            next.textContent = single || free(at) < 0 ? 'Your ballot' : 'Next race';
            spoken.textContent = Array.from(told.children, function (part) {
                return Array.from(part.matches('p') ? [part] : part.querySelectorAll('.lunara-ballot-who, b, i'), function (piece) { return piece.textContent; }).filter(Boolean).join(', ');
            }).join('. ');

            view = race.picture;
            if (won.length && !won.includes(race.call)) {
                const image = picture(won[0].dataset.key, '(min-width: 600px) 72vw, 100vw');
                view = image ? frame(image) : null;
            }
            if (view) {
                light(view);
                if (moving && !calm.matches && view.animate) {
                    const from = sign.getBoundingClientRect(), whole = ground.getBoundingClientRect();
                    view.animate(aperture(from.left + from.width / 2 - whole.left, from.top + from.height / 2 - whole.top, Math.hypot(whole.width, whole.height) * 1.25), { duration: 1050, easing: 'cubic-bezier(.5, 0, .3, 1)' });
                }
            }
            if (moving && !calm.matches && sign.animate) {
                sign.animate([{ transform: 'rotate(-216deg) scale(.4)' }, { transform: 'none' }], { duration: 1050, easing: 'cubic-bezier(.3, .8, .2, 1)' });
                move(race.call, main);
                if (!agree) move(name, told.firstChild);
            }
            if (byKey) next.focus({ preventScroll: true });
            else if (moving && !single && !calm.matches) context.timeout(function () { if (phase === 'told') root.classList.add('is-running'); }, 900);
        }

        function advance(byKey) {
            phase = 'mark';
            root.classList.remove('is-running');
            root.classList.add('is-leaving');
            later(function () {
                const to = single ? -1 : free(at);
                if (to >= 0) {
                    ask(to, byKey);
                    return;
                }
                show(byKey, !single);
                rise('smooth');
            }, 260);
        }

        /* ---- The sheet ------------------------------------------------------ */

        /** Whether each race has a winner. */
        const over = function () { return races.every(function (race) { return (winners[race.slug] || []).length; }); };

        /** The night has its own order: the newest winner on the large tile, the older ones after it, and then the races that wait. */
        function place() {
            const came = Object.keys(winners).filter(function (slug) { return winners[slug].length; }).reverse(), held = document.activeElement;
            const rank = function (race) { const n = came.indexOf(race.slug); return n < 0 ? came.length : n; };
            races.slice().sort(function (one, other) { return rank(one) - rank(other); }).forEach(function (race, n) {
                if (sheet.children[n] !== race.tile) sheet.insertBefore(race.tile, sheet.children[n]);
                sizes.forEach(function (size) { race.tile.classList.remove(...size); });
                race.tile.classList.add(...sizes[n]);
                if (!n && wide && race.image && race.image.srcset) race.image.sizes = wide;
            });
            if (sheet.contains(held) && held !== document.activeElement) held.focus({ preventScroll: true }); // A tile that moves drops the focus.
        }

        /** Each tile goes from its old place to its new one. The tile of a new winner turns instead. */
        function slide(change) {
            const before = races.map(function (race) { return race.tile.getBoundingClientRect(); });
            change();
            if (calm.matches) return;
            races.forEach(function (race, n) {
                const from = before[n], now = race.tile.getBoundingClientRect(), x = from.left - now.left, y = from.top - now.top;
                const size = from.width / now.width, even = Math.abs(from.height / now.height / size - 1) < 0.1;
                if (race.tile.classList.contains('is-news') || !(x || y) || !race.tile.animate) return;
                race.tile.animate([
                    { transformOrigin: '0 0', transform: 'translate(' + x + 'px, ' + y + 'px) scale(' + (even ? size : 1) + ')' },
                    { transformOrigin: '0 0', transform: 'none' }
                ], { duration: 800, easing: 'cubic-bezier(.3, .8, .2, 1)' });
            });
        }

        /**
         * One race on the sheet. The name on it is the reader's name, and after the show began the
         * winner. A race without a winner then waits in the dark, with the name of the reader or
         * the call.
         */
        function draw(race) {
            const own = nameOf(race, mine(race)), won = wonBy(race), night = locked(), tile = race.tile;
            const judge = races.some(mine) ? own : race.call; // Without a ballot, the reader sees how Lunara Film does.
            const shown = won[0] || own || (night ? race.call : null), called = shown === race.call;
            const film = called || !shown ? '' : shown.dataset.key.split(':')[0];
            const room = tile.classList.contains('is-large') ? '(min-width: 936px) 34vw, (min-width: 600px) 67vw, 100vw' : '(min-width: 936px) 17vw, (min-width: 600px) 34vw, 50vw';
            const line = function (what, words) { race.lines[what].hidden = !words; race.lines[what].textContent = words; };
            race.lines.race.textContent = (won.length && tile.classList.contains('is-large') && !over() ? 'Latest winner: ' : '') + race.short;
            race.lines.name.textContent = won.length > 1 ? won.map(first).join(' and ') : !shown ? 'Not marked' : called && !won.length ? race.said : first(shown);
            line('film', won.length ? filmsBy(won) : !shown ? '' : called ? race.film : second(shown));
            line('house', won.length || !own || called ? '' : race.said);
            line('right', won.length ? who(race, won, true) || 'No one called it' : night && race.lines.house.hidden ? who(race, [shown], true) : '');
            tile.classList.toggle('is-full', !race.lines.house.hidden || !race.lines.right.hidden);
            tile.classList.toggle('is-same', won.length ? won.includes(race.call) : called && !night);
            tile.classList.toggle('is-blank', !shown);
            tile.classList.toggle('is-waiting', night && !won.length);
            tile.classList.toggle('is-won', won.length > 0);
            tile.classList.toggle('is-lost', won.length > 0 && !won.includes(judge));
            if (race.other && race.other.dataset.film !== film) {
                race.other.remove();
                race.other = null;
            }
            if (film && !race.other && (race.other = picture(film, room))) {
                race.other.dataset.film = film;
                tile.prepend(race.other);
            }
            if (race.other) race.other.sizes = room;
            if (race.image) race.image.hidden = Boolean(race.other) || Boolean(shown) && filmOf(shown) !== filmOf(race.call);
            race.door.setAttribute('aria-label', [race.title.textContent, won.length ? 'Winner: ' + won.map(first).join(' and ') : '', own ? 'You: ' + first(own) : 'Not marked', 'Lunara Film: ' + race.said].filter(Boolean).join('. ') + '.');
        }

        /** The film with the most wins on this ballot, and what that means. */
        function most() {
            const films = {};
            races.forEach(function (race) {
                const own = nameOf(race, mine(race));
                if (own) films[filmOf(own)] = (films[filmOf(own)] || 0) + 1;
            });
            const film = Object.keys(films).sort(function (a, b) { return films[b] - films[a]; })[0];
            return film && films[film] > 1 ? { film: film, wins: films[film] } : null;
        }

        /**
         * What the two ballots, or the three, have in common.
         *
         * @return {string} The newest winner, when only the sheet shows it.
         */
        function sum() {
            const brief = root.classList.contains('is-short');
            const all = races.length, agree = same(mine, house), top = most(), done = races.filter(mine).length;
            const decided = races.filter(function (race) { return (winners[race.slug] || []).length; });
            const right = function (ballot) { return decided.filter(function (race) { return winners[race.slug].includes(ballot(race)); }).length; };
            const end = over(), last = races.find(function (race) { return race.slug === Object.keys(winners).pop(); });
            const latest = last && !end && wonBy(last).length ? 'Latest winner: ' + wonBy(last).map(first).join(' and ') + ', ' + last.title.textContent + '.' : '';
            let number = agree, words = agree === all ? 'You and Lunara Film agree on every race.' : agree ? 'You and Lunara Film agree.' : 'You and Lunara Film never agree.', more = [];
            if (locked()) {
                const you = right(mine), film = right(house), by = Math.abs(you - film), left = all - decided.length;
                number = done ? you : film;
                words = !decided.length ? 'The show is on. Each winner comes here.'
                    : !done ? 'Right calls by Lunara Film.'
                        : by ? (you > film ? 'You ' + (end ? 'beat' : 'lead') + ' Lunara Film by ' + by + '.' : 'Lunara Film ' + (end ? 'beat you' : 'leads') + ' by ' + by + '.')
                            : 'You and Lunara Film ' + (end ? 'end even.' : 'are even.');
                if (decided.length && (done || friend)) more.push((done ? 'You:\u00a0' + you + '. ' : '') + (friend ? 'Your friend:\u00a0' + right(theirs) + '. ' : '') + 'Lunara Film:\u00a0' + film + '.'); // A number stays with its word.
                if (decided.length && !end) more.push(left + (left === 1 ? '\u00a0race' : '\u00a0races') + ' to go.');
                if (latest && brief) more.push(latest);
                copy.hidden = end;
            } else {
                if (friend) more.push('You and your friend agree on ' + same(mine, theirs) + '.');
                if (top) more.push('On your ballot, ' + top.film + ' wins ' + top.wins + ' Oscars.' + (top.wins > RECORD ? ' No film ever won more than ' + RECORD + '.' : top.wins === RECORD ? ' That ties the record.' : ''));
            }
            score.textContent = '';
            score.append(make('b', '', number), ' of ' + (locked() && !end ? decided.length : all));
            score.hidden = locked() && !decided.length;
            verdict.textContent = words;
            wins.textContent = more.join(' ');
            again.hidden = locked() || !done;
            share.hidden = !done;
            return brief ? '' : latest;
        }

        /**
         * Show the sheet.
         *
         * byKey  Whether the reader works with the keyboard.
         * fresh  Whether the last race was marked now: then the races that agree light up one after the other.
         * brief  Whether only the result shows, on Home.
         */
        function show(byKey, fresh, brief) {
            const move = Boolean(fresh) && !calm.matches && !locked();
            clear();
            phase = 'sheet';
            single = false;
            root.classList.add('is-sheet');
            root.classList.toggle('is-short', Boolean(brief));
            place();
            races.forEach(draw);
            sum();
            if (!locked()) copy.hidden = true;
            stage.hidden = true;
            result.hidden = false;
            sheet.hidden = Boolean(brief);
            open.hidden = !brief;
            open.textContent = locked() ? 'See all races' : 'See your ballot';
            sheet.classList.toggle('is-new', move);
            if (move) {
                const figure = score.querySelector('b');
                let lights = 0;
                figure.style.minWidth = figure.getBoundingClientRect().width + 'px'; // The words beside it stay in their place.
                figure.textContent = '0';
                races.forEach(function (race, n) {
                    if (mine(race) === house(race)) context.timeout(function () { lights += 1; figure.textContent = lights; }, 500 + n * 90);
                });
            }
            if (byKey) verdict.focus({ preventScroll: true });
        }

        /** Open one race from the sheet, with the call and what Lunara Film says about it. */
        function look(n, byKey) {
            const own = nameOf(races[n], mine(races[n]));
            single = true;
            ask(n, byKey && !own);
            if (own || locked()) tell(own, byKey, false);
            rise('instant');
        }

        /* ---- For a friend ------------------------------------------------------ */

        function pack() {
            const code = [];
            races.forEach(function (race) { const place = race.names.indexOf(nameOf(race, mine(race))); if (place >= 0) code[race.place] = PLACES[place]; });
            return facts.letter + Array.from(code, function (place) { return place || '-'; }).join('');
        }

        /** The marks in an address, or null when its names are not the names of today. */
        function unpack(code) {
            const found = {};
            if (!code || code.charAt(0) !== facts.letter) return null;
            races.forEach(function (race) { const name = race.names[PLACES.indexOf(code.charAt(race.place + 1) || '-')]; if (name) found[race.slug] = name.dataset.key; });
            return Object.keys(found).length ? found : null;
        }

        async function pass() {
            const label = share.textContent, top = most(), url = facts.send + '?ballot=' + pack() + '#ballot';
            const line = locked() && !score.hidden ? ': ' + score.textContent + ' right.' : top ? ': ' + top.film + ' wins ' + top.wins + ' Oscars.' : '.';
            const message = 'My ' + facts.year + ' Oscar ballot' + line + (locked() ? '' : ' Mark yours, and see where we agree.');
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

        /* ---- The night ------------------------------------------------------------ */

        /** Ask for the winners while the show runs and this section is on the screen. */
        async function follow() {
            if (!locked() || (asked && Date.now() > facts.opens * 1000 + LIVE) || document.hidden || !root.classList.contains('is-seen')) return;
            try {
                const answer = await window.fetch(facts.results, { signal: context.signal, cache: 'no-store' });
                if (!answer.ok) return;
                const now = (await answer.json()).winners;
                asked = true; // A page from a cache can be older than the last winner, so each one asks at least once.
                if (JSON.stringify(now) === JSON.stringify(winners)) return;
                races.forEach(function (race) { race.tile.classList.toggle('is-news', JSON.stringify(now[race.slug]) !== JSON.stringify(winners[race.slug])); });
                winners = now;
                if (phase === 'sheet') {
                    slide(place);
                    races.forEach(draw);
                    spoken.textContent = [sum(), verdict.textContent, wins.textContent].filter(Boolean).join(' ');
                }
            } catch (error) { /* The next one comes in 20 seconds. */ }
        }

        /** The show began: the marks are final. */
        function lock() {
            if (final) return;
            final = true;
            copy.textContent = 'All ballots are final.';
            copy.hidden = false;
            days.hidden = true;
            show(false, false, root.hasAttribute('data-home'));
            follow();
            context.interval(follow, 20000);
        }

        /* ---- Start ------------------------------------------------------------------ */

        races.forEach(function (race, n) {
            race.tile.style.setProperty('--n', n);
            const name = nameOf(race, kept.marks[race.slug]) || race.names.find(function (one) { return kept.marks[race.slug] === early(one); });
            if (name) marked[race.slug] = name.dataset.key;
            marks.append(document.createElement('li'));
        });
        const code = new URLSearchParams(window.location.search).get('ballot');
        const lost = races.filter(function (race) { return kept.marks[race.slug] && !marked[race.slug]; }).length; // Names that are not on the ballot now.
        letter = [code, kept.friend].find(function (one) { return unpack(one) && one !== pack(); }) || '';
        friend = unpack(letter);
        if (friend && letter === code) {
            copy.textContent = 'A friend sent you a ballot. Mark yours, and see where you agree.';
            keep();
        } else if (facts.nominees && kept.letter && kept.letter !== facts.letter && lost) copy.textContent = 'The nominations are out. ' + (lost === 1 ? '1 of your marks is' : lost + ' of your marks are') + ' not nominated. Choose again.';

        spoken.className = 'lunara-screen-reader-text';
        spoken.setAttribute('aria-live', 'polite');
        marks.setAttribute('aria-hidden', 'true');
        verdict.tabIndex = -1;
        foot.append(back, marks, next);
        stage.prepend(ground);
        stage.append(told, foot);
        ways.append(open, share, again);
        result.append(score, verdict, wins, ways);
        inner.insertBefore(result, sheet);
        inner.append(spoken);
        root.classList.add('is-on');

        const opens = new Date(facts.opens * 1000), now = new Date();
        const left = Math.round((new Date(opens.getFullYear(), opens.getMonth(), opens.getDate()) - new Date(now.getFullYear(), now.getMonth(), now.getDate())) / 864e5);
        days.append(make('b', '', left > 0 ? left : 'Today'), left > 0 ? (left === 1 ? ' day' : ' days') : '', make('span', '', left > 0 ? ' to the show' : ''));
        days.hidden = locked();

        /** Light that reaches both edges of the screen, or of the column. */
        const reach = function () {
            const box = inner.getBoundingClientRect(), full = window.getComputedStyle(root).clipPath !== 'none';
            const edge = full ? { left: 0, right: document.documentElement.clientWidth } : root.getBoundingClientRect();
            root.style.setProperty('--ballot-left', edge.left - box.left + 'px');
            root.style.setProperty('--ballot-right', box.right - edge.right + 'px');
        };
        context.observe(new ResizeObserver(reach)).observe(inner);
        reach();

        context.on(stage, 'click', function (event) {
            const name = event.target.closest('.lunara-ballot-names button');
            if (name) choose(name, !event.detail);
            else if (phase === 'told' && root.classList.contains('is-running') && !event.target.closest('button')) advance(false);
        });
        context.on(stage, 'pointermove', function (event) { // The next race waits while the mouse is on the words. Words that come under a resting mouse send this too.
            const now = event.clientX + ' ' + event.clientY;
            if (event.pointerType !== 'mouse' || now === spot) return;
            spot = now;
            root.classList.toggle('is-held', phase === 'told' && told.contains(event.target));
            if (phase !== 'ask') return;
            const box = stage.getBoundingClientRect();
            stage.style.setProperty('--aside', ((event.clientX - box.left) / box.width * 2 - 1).toFixed(2)); // From -1 at the left side to 1 at the right one.
            stage.style.setProperty('--ahead', ((event.clientY - box.top) / box.height * 2 - 1).toFixed(2));
            warm(event.target.closest('.lunara-ballot-film'));
        });
        context.on(stage, 'pointerleave', function () {
            stage.style.removeProperty('--aside');
            stage.style.removeProperty('--ahead');
            warm(null);
        });
        context.on(back, 'click', function (event) {
            if (phase === 'told') ask(at, !event.detail);
            else if (phase === 'ask' && single) show(!event.detail);
            else if (phase === 'ask') ask(at - 1, !event.detail);
        });
        context.on(next, 'click', function (event) {
            const to = free(at);
            if (phase === 'told') advance(!event.detail);
            else if (phase === 'ask' && to >= 0) ask(to, !event.detail);
            else if (phase === 'ask') {
                show(!event.detail);
                rise('smooth');
            }
        });
        context.on(next, 'animationend', function () { if (phase === 'told') advance(false); });
        context.on(open, 'click', function (event) { show(!event.detail); });
        context.on(share, 'click', pass);
        context.on(again, 'click', function (event) {
            if (!again.classList.contains('is-sure')) {
                again.classList.add('is-sure');
                again.textContent = 'Delete all marks?';
                context.timeout(function () { again.classList.remove('is-sure'); again.textContent = 'Start again'; }, 4000);
                return;
            }
            races.forEach(function (race) { delete marked[race.slug]; });
            keep();
            ask(0, !event.detail);
        });
        context.on(document, 'visibilitychange', function () {
            if (locked()) lock();
            follow();
        });

        context.observe(new IntersectionObserver(function (entries) {
            root.classList.toggle('is-seen', entries[entries.length - 1].isIntersecting);
            follow();
        }, { rootMargin: '200px 0px' })).observe(root);
        context.observe(new IntersectionObserver(function (entries, watch) {
            if (!entries[entries.length - 1].isIntersecting) return;
            watch.disconnect();
            near = true;
            if (phase === 'ask') dress();
        }, { rootMargin: '100% 0px' })).observe(root);
        context.observe(new IntersectionObserver(function (entries) {
            if (seen || !entries[entries.length - 1].isIntersecting) return;
            seen = true;
            enter();
        }, { threshold: 0.12 })).observe(stage);

        const start = free(-1);
        if (locked()) lock();
        else {
            if (start >= 0) ask(start, false);
            else show(false, false, root.hasAttribute('data-home') && !friend); // Home is not the place for a ballot that is done.
            if (left < 2) context.timeout(lock, opens - now);
        }
        if (code) root.scrollIntoView({ block: 'start', behavior: 'instant' });
    }

    window.LunaraApp.register('ballot', function (page, context) {
        page.querySelectorAll('[data-lunara-ballot]').forEach(function (root) { mount(root, context); });
    });
}());
