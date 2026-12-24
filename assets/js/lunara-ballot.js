/*
 * The ballot: a reader marks a winner in each race, and sees the call of Lunara
 * Film after each mark.
 *
 * The page prints all races with their names, and the sheet with all calls. This
 * script shows one race at a time. After a mark, all other names leave, the
 * reader's name and the call stay, and the picture of the call opens like the
 * aperture in the sign of Lunara Film. Then the next race comes. At the end the
 * sheet shows where both agree.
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
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)');
    const mouse = window.matchMedia('(hover: hover) and (pointer: fine)');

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
        const stills = new Map();
        const sizes = races.map(function (race) { return Array.from(race.tile.classList).filter(function (name) { return /^is-(large|wide)/.test(name); }); });
        const wide = races[0].image ? races[0].image.sizes : ''; // How wide the picture on the large tile is.
        let letter = '';        // The ballot of a friend, as in an address.
        let friend = null;      // The marks in it.
        let at = 0;             // The race on the stage.
        let phase = 'ask';      // 'ask', 'mark' for a moment, 'told' with the call beside the mark, or 'sheet'.
        let single = false;     // Whether the reader opened this race from the sheet.
        let seen = false;       // Whether the stage came on the screen.
        let final = false;      // Whether the show began.
        let asked = false;      // Whether the site told the winners to this page.
        let aim = null;         // The name under the mouse.
        let spot = '';          // Where the mouse was last.
        let lit = null;         // The race whose colours are on the stage.
        let view = null;        // The picture on the stage.
        let still = null;       // The film under the mouse.
        let winners = facts.winners;

        const locked = function () { return Date.now() >= facts.opens * 1000; };
        const nameOf = function (race, key) { return key ? race.names.find(function (name) { return name.dataset.key === key; }) : undefined; };
        const first = function (name) { return name.querySelector('b').textContent; };
        const second = function (name) { const film = name.querySelector('i'); return film ? film.textContent : ''; };
        const filmOf = function (name) { return second(name) || first(name); };
        const stillOf = function (key, size) { const path = facts.stills[key.split(':')[0]]; return path ? 'https://image.tmdb.org/t/p/w' + size + path : ''; };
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

        /* ---- The light ---------------------------------------------------- */

        /** The colours of a picture, as a few large dots that melt into light. In 2 steps, so that a large screen shows no squares. */
        function melt(canvas, image) {
            const dots = document.createElement('canvas'), few = dots.getContext('2d'), many = canvas.getContext('2d');
            if (!few || !many || !image.naturalWidth) return;
            dots.width = 6;
            dots.height = 4;
            few.drawImage(image, 0, 0, 6, 4);
            few.globalCompositeOperation = 'screen'; // A dark picture gives light too.
            few.drawImage(dots, 0, 0);
            few.drawImage(dots, 0, 0);
            few.globalCompositeOperation = 'multiply';
            few.fillStyle = '#b0a8a0';
            few.fillRect(0, 0, 6, 4);
            canvas.width = 144;
            canvas.height = 96;
            many.imageSmoothingQuality = 'high';
            many.drawImage(dots, 0, 0, 144, 96);
        }

        /** A picture for the ground. */
        function frame(image, address) {
            const layer = make('div', 'picture');
            image.alt = '';
            image.decoding = 'async';
            image.src = address;
            layer.append(image);
            return layer;
        }

        /** The picture of a race: before the mark only its colours, and after it all of it. */
        function prepare(race) {
            if (race.glow || !race.image) return;
            const image = new Image();
            race.glow = make('canvas', 'glow');
            image.className = race.image.className;
            image.onload = function () { melt(race.glow, image); race.glow.classList.add('is-here'); };
            if (race.image.srcset) {
                image.sizes = '(min-width: 600px) 72vw, 100vw';
                image.srcset = race.image.srcset;
            }
            race.picture = frame(image, race.image.src);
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

        function shine(race) {
            prepare(race);
            if (lit && lit !== race) dim(lit.glow);
            if (lit !== race && race.glow) light(race.glow);
            lit = race;
            dim(view);
            view = null;
        }

        /** The film under the mouse shows behind the names. */
        function project(name) {
            const address = name && phase === 'ask' && mouse.matches ? stillOf(name.dataset.key, 1280) : '';
            if (address && !stills.has(address)) {
                const layer = make('div', 'still'), image = layer.appendChild(new Image());
                image.alt = '';
                image.onload = function () { layer.classList.add('is-here'); };
                image.src = address;
                stills.set(address, layer);
            }
            const layer = stills.get(address) || null;
            if (layer === still) return;
            dim(still);
            still = layer;
            if (layer) light(layer);
        }

        /** Wait a moment, because the mouse passes other names on its way. */
        function point(name) {
            if (name === aim) return;
            aim = name;
            context.timeout(function () { if (name === aim) project(name); }, 110);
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
            const race = races[n], key = mine(race), after = races[free(n)];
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
                name.setAttribute('aria-pressed', String(own));
                if (drawing) drawing.remove();
                if (own) name.append(pen());
            });
            enter();
            back.hidden = !n && !single;
            back.textContent = single ? 'Your ballot' : 'Back';
            next.hidden = single;
            next.textContent = key ? 'Next' : 'Skip';
            shine(race);
            count();
            if (byKey) race.title.focus({ preventScroll: true });
            if (after) prepare(after);
        }

        function choose(name, byKey) {
            const race = races[at];
            if (phase !== 'ask') return;
            if (locked()) {
                lock();
                return;
            }
            phase = 'mark';
            point(null);
            project(null);
            race.names.forEach(function (one) {
                const drawing = one.querySelector('.lunara-ballot-pen');
                one.setAttribute('aria-pressed', String(one === name));
                if (drawing) drawing.remove();
            });
            name.append(pen());
            name.classList.add('is-mark');
            marked[race.slug] = name.dataset.key;
            keep();
            count();
            root.classList.add('is-marked');
            later(function () { race.call.classList.add('is-call'); }, 280);
            later(function () { tell(name, byKey, true); }, 780);
        }

        /** A name moves from its place in the list to its place beside the picture. */
        function fly(name, element) {
            const from = name.getBoundingClientRect(), now = element.getBoundingClientRect();
            const size = parseFloat(window.getComputedStyle(name).fontSize) / parseFloat(window.getComputedStyle(element).fontSize);
            element.animate([
                { transformOrigin: '0 0', transform: 'translate(' + (from.left - now.left) + 'px, ' + (from.top - now.top) + 'px) scale(' + size + ')' },
                { transformOrigin: '0 0', transform: 'none' }
            ], { duration: 640, fill: 'backwards', easing: 'cubic-bezier(.3, .9, .25, 1)' });
        }

        function side(name, who, title, film) {
            const element = make('div', name);
            element.append(make('span', 'who', who), make('b', '', title));
            if (film) element.append(make('i', '', film));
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

        /** The mark and the call, side by side, and the picture. After the show began, the winner is first. */
        function tell(name, byKey, moving) {
            const race = races[at], agree = name === race.call, won = wonBy(race), mate = nameOf(race, theirs(race));
            const main = won.length ? side('house', 'Winner', won.map(first).join(' and '), filmsBy(won)) : side('house', who(race, [race.call]), race.said, race.film);
            const sign = won.length ? null : main.insertBefore(make('span', 'sign'), main.firstChild);
            const high = stage.offsetHeight;
            const others = won.length ? [[name, 'You'], [mate, 'Your friend'], [race.call, 'Lunara Film']] : mate && mate !== name && mate !== race.call ? [[mate, 'Your friend']] : [];
            told.textContent = '';
            if (name && !agree && !won.length) told.append(side('you', who(race, [name]), first(name), second(name)));
            told.append(main);
            others.forEach(function (one) {
                if (one[0]) told.append(make('p', won.includes(one[0]) ? 'mate is-right' : 'mate', one[1] + ': ' + (one[0] === race.call ? race.said : first(one[0]))));
            });
            told.append(make('p', 'note', race.note));
            phase = 'told';
            root.style.setProperty('--stay', 2400 + race.note.length * 32 + 'ms'); // The time to read it.
            root.classList.add('is-told', 'is-marked');
            root.classList.toggle('is-tight', stage.offsetHeight > high); // Long words get smaller type, so the page does not move.
            back.hidden = locked();
            back.textContent = 'Change';
            next.hidden = false;
            next.textContent = single || free(at) < 0 ? 'Your ballot' : 'Next race';
            spoken.textContent = Array.from(told.children, function (part) { return Array.from(part.childNodes, function (piece) { return piece.textContent; }).filter(Boolean).join(', '); }).join('. ');

            view = race.picture;
            if (won.length && !won.includes(race.call)) {
                const address = stillOf(won[0].dataset.key, 1280);
                view = address ? frame(new Image(), address) : null;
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
                fly(race.call.querySelector('b'), main.querySelector('b'));
                if (!agree) fly(name.querySelector('b'), told.firstChild.querySelector('b'));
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
            const picture = called || !shown ? '' : stillOf(shown.dataset.key, tile.classList.contains('is-large') ? 1280 : 780);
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
            if (race.image) race.image.hidden = Boolean(picture) || Boolean(shown) && filmOf(shown) !== filmOf(race.call);
            if (picture && !race.other) {
                race.other = new Image();
                race.other.alt = '';
                race.other.loading = 'lazy';
                tile.prepend(race.other);
            }
            if (race.other) {
                race.other.hidden = !picture;
                if (picture) race.other.src = picture;
            }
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
            project(null);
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
            if (nameOf(race, kept.marks[race.slug])) marked[race.slug] = kept.marks[race.slug];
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
        context.on(stage, 'pointerover', function (event) { if (event.pointerType === 'mouse') point(event.target.closest('.lunara-ballot-names button')); });
        context.on(stage, 'pointerleave', function () { point(null); });
        context.on(stage, 'pointermove', function (event) { // The next race waits while the mouse is on the words. Words that come under a resting mouse send this too.
            const now = event.screenX + ' ' + event.screenY;
            if (event.pointerType !== 'mouse' || now === spot) return;
            spot = now;
            root.classList.toggle('is-held', phase === 'told' && told.contains(event.target));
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
