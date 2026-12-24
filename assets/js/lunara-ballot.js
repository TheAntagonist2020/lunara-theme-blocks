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
 * When the show begins, the marks are final. The winners then come every 20
 * seconds, and both ballots score.
 */
(function () {
    'use strict';

    if (!window.LunaraApp) return;

    const STORE = 'lunara-ballot'; // The letter of the names, the mark of each race, and whether the ballot is complete.
    const RECORD = 11;             // The most Oscars that one film ever won.
    const STAY = 5200;             // How long the call stays before the next race comes, in milliseconds.
    const PLACES = '0123456789abcdefghijklmnopqrstuvwxyz';
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)');
    const mouse = window.matchMedia('(hover: hover) and (pointer: fine)');

    /** What this browser keeps. A private window keeps nothing. */
    function recall() {
        try {
            const kept = JSON.parse(window.localStorage.getItem(STORE));
            return kept && typeof kept === 'object' && kept.marks ? kept : { marks: {} };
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
            const names = Array.from(element.querySelectorAll('button')), tile = sheet.children[n];
            const of = function (name) { const found = tile.querySelector('.lunara-ballot-tile-' + name); return found ? found.textContent : ''; };
            return {
                slug: element.dataset.race,
                place: Number(element.dataset.place),
                title: element.querySelector('.lunara-ballot-race-name'),
                element: element,
                names: names,
                call: names[Number(element.dataset.call)],
                tile: tile,
                image: tile.querySelector('img'),
                said: of('name'), // The call can name one of two people who stand for a film.
                film: of('film'),
                note: of('note')
            };
        });

        const ground = make('div', 'ground'), told = make('div', 'told'), foot = make('div', 'foot');
        const back = button('back'), next = button('next'), marks = make('ol', 'marks'), spoken = document.createElement('p');
        const result = make('div', 'result'), score = make('p', 'score'), verdict = make('p', 'verdict'), wins = make('p', 'wins');
        const ways = make('div', 'ways'), open = button('open', 'See your ballot'), share = button('share', 'Send to a friend'), again = button('again', 'Start again');
        const kept = recall(), marked = {}; // Race => key of the name.
        const stills = new Map();
        let friend = null;      // The marks of a friend.
        let at = 0;             // The race on the stage.
        let phase = 'ask';      // 'ask', 'told' with the call beside the mark, or 'sheet'.
        let single = false;     // Whether the reader opened this race from the sheet.
        let lit = null;         // The race whose colours are on the stage.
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
            const done = races.every(function (race) { return marked[race.slug]; });
            try { window.localStorage.setItem(STORE, JSON.stringify({ letter: facts.letter, marks: marked, done: done })); } catch (error) { /* See recall. */ }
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

        /** The picture of a race: before the mark only its colours, and after it all of it. */
        function prepare(race) {
            if (race.glow || !race.image) return;
            const image = new Image();
            race.glow = make('canvas', 'glow');
            race.picture = make('div', 'picture');
            image.className = race.image.className;
            image.alt = '';
            image.decoding = 'async';
            image.onload = function () { melt(race.glow, image); race.glow.classList.add('is-here'); };
            if (race.image.srcset) {
                image.sizes = '(min-width: 936px) 68vw, 100vw';
                image.srcset = race.image.srcset;
            }
            image.src = race.image.src;
            race.picture.append(image);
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
            if (lit) dim(lit.picture);
            if (lit !== race && race.glow) light(race.glow);
            lit = race;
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

        /* ---- One race ------------------------------------------------------ */

        /** The next race without a mark, or -1. */
        function free(from) {
            for (let n = 1; n <= races.length; n += 1) {
                const race = (from + n + races.length) % races.length;
                if (!marked[races[race].slug]) return race;
            }
            return -1;
        }

        function count() {
            Array.from(marks.children).forEach(function (mark, n) {
                const key = mine(races[n]);
                mark.className = (n === at ? 'is-now ' : '') + (key ? (key === house(races[n]) ? 'is-same' : 'is-own') : '');
            });
        }

        function clear() {
            root.classList.remove('is-told', 'is-marked', 'is-leaving', 'is-running', 'is-same', 'is-sheet');
        }

        /** Put a race on the stage. */
        function ask(n, byKey) {
            const race = races[n], key = mine(race), after = races[free(n)];
            clear();
            at = n;
            phase = 'ask';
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
            context.frame(function () { context.frame(function () { race.element.classList.add('is-in'); }); });
            back.hidden = !n && !single;
            back.textContent = single ? 'Your ballot' : 'Back';
            next.hidden = single;
            next.textContent = key ? 'Next' : 'Skip';
            shine(race);
            count();
            if (byKey) race.title.focus({ preventScroll: true });
            if (after && after !== race) prepare(after);
        }

        function choose(name, byKey) {
            const race = races[at];
            if (phase !== 'ask' || locked()) return;
            phase = 'told';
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

        /** The mark and the call, side by side, and the picture. */
        function tell(name, byKey, moving) {
            const race = races[at], agree = name === race.call, other = theirs(race);
            const mate = nameOf(race, other), withYou = other === name.dataset.key, withHouse = other === house(race);
            const call = side('house', (agree ? 'You' + (withYou ? ', your friend' : '') + ' and ' : withHouse ? 'Your friend and ' : '') + 'Lunara Film', race.said, race.film);
            const sign = call.insertBefore(make('span', 'sign'), call.firstChild);
            told.textContent = '';
            if (!agree) told.append(side('you', withYou ? 'You and your friend' : 'You', first(name), second(name)));
            told.append(call);
            if (mate && !withYou && !withHouse) told.append(make('p', 'mate', 'Your friend: ' + first(mate)));
            told.append(make('p', 'note', race.note));
            root.classList.toggle('is-same', agree);
            root.classList.add('is-told', 'is-marked');
            back.hidden = locked();
            back.textContent = 'Change';
            next.hidden = false;
            next.textContent = single ? 'Your ballot' : free(at) < 0 ? 'See your ballot' : 'Next race';
            spoken.textContent = (agree ? 'You and Lunara Film: ' : 'You: ' + first(name) + '. Lunara Film: ') + race.said + '. ' + race.note;

            if (race.picture) {
                light(race.picture);
                if (moving && !calm.matches && race.picture.animate) {
                    const from = sign.getBoundingClientRect(), whole = ground.getBoundingClientRect();
                    race.picture.animate(aperture(from.left + from.width / 2 - whole.left, from.top + from.height / 2 - whole.top, Math.hypot(whole.width, whole.height) * 1.25), { duration: 1050, easing: 'cubic-bezier(.5, 0, .3, 1)' });
                }
            }
            if (moving && !calm.matches && sign.animate) {
                sign.animate([{ transform: 'rotate(-216deg) scale(.4)' }, { transform: 'none' }], { duration: 1050, easing: 'cubic-bezier(.3, .8, .2, 1)' });
                fly(race.call.querySelector('b'), call.querySelector('b'));
                if (!agree) fly(name.querySelector('b'), told.firstChild.querySelector('b'));
            }
            if (byKey) next.focus({ preventScroll: true });
            else if (moving && !single && !calm.matches) context.timeout(function () { if (phase === 'told') root.classList.add('is-running'); }, 900);
        }

        function advance(byKey) {
            if (root.classList.contains('is-leaving')) return;
            root.classList.remove('is-running');
            root.classList.add('is-leaving');
            later(function () {
                if (single || free(at) < 0) show(byKey, !single);
                else ask(free(at), byKey);
            }, 260);
        }

        /* ---- The sheet ------------------------------------------------------ */

        /** One race on the sheet. Before the show it has the reader's name, and after it the winner. */
        function draw(race) {
            const own = nameOf(race, mine(race)), won = (winners[race.slug] || []).map(function (key) { return nameOf(race, key); }).filter(Boolean);
            const agree = own === race.call, shown = won[0] || own || race.call, calls = shown === race.call;
            const tile = race.tile, picture = calls ? '' : stillOf(shown.dataset.key, 780);
            const words = function (name) { return tile.querySelector('.lunara-ballot-tile-' + name) || tile.insertBefore(make('p', 'tile-' + name), tile.querySelector('.lunara-ballot-tile-note')); };
            const right = won.includes(own), rightHouse = won.includes(race.call);
            words('name').textContent = won.length ? won.map(first).join(' and ') : own ? first(own) : 'No mark';
            words('film').textContent = calls && !won.length ? race.film : second(shown);
            words('side').textContent = won.length
                ? (own ? (right ? 'You are right' : 'You: ' + first(own)) : '')
                : agree || !own ? '' : 'Lunara Film: ' + race.said;
            tile.classList.toggle('is-same', won.length ? rightHouse : agree);
            tile.classList.toggle('is-won', won.length > 0);
            tile.classList.toggle('is-right', right);
            tile.classList.toggle('is-wrong', won.length > 0 && Boolean(own) && !right);
            tile.classList.toggle('is-blank', !own && !won.length);
            if (race.image) race.image.hidden = !calls;
            if (!race.other && picture) {
                race.other = new Image();
                race.other.alt = '';
                race.other.loading = 'lazy';
                race.other.className = 'is-film';
                tile.prepend(race.other);
            }
            if (race.other) {
                race.other.hidden = !picture;
                if (picture) race.other.src = picture;
            }
            if (!race.door) {
                race.door = tile.appendChild(button('door'));
                context.on(race.door, 'click', function (event) { look(races.indexOf(race), !event.detail); });
            }
            race.door.setAttribute('aria-label', [race.title.textContent, won.length ? 'Winner: ' + won.map(first).join(' and ') : '', own ? 'You: ' + first(own) : 'No mark', 'Lunara Film: ' + race.said].filter(Boolean).join('. ') + '.');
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

        /** What the two ballots, or the three, have in common. */
        function sum() {
            const all = races.length, agree = same(mine, house), top = most(), done = races.filter(mine).length;
            const decided = races.filter(function (race) { return (winners[race.slug] || []).length; });
            const right = function (ballot) { return decided.filter(function (race) { return winners[race.slug].includes(ballot(race)); }).length; };
            const over = decided.length === all;
            let number = agree, words = 'You and Lunara Film agree on ' + (agree === all ? 'all ' + all : agree ? agree + ' of ' + all : 'none of ' + all) + ' races.', more = [];
            if (locked()) {
                const you = right(mine), film = right(house), by = Math.abs(you - film);
                number = done ? you : film;
                words = !decided.length ? 'The show is on. Each winner comes here.'
                    : over ? (!done ? 'Lunara Film was right in ' + film + ' of ' + all + ' races.' : by ? (you > film ? 'You beat Lunara Film by ' + by + '.' : 'Lunara Film beat you by ' + by + '.') : 'You and Lunara Film end even.')
                        : decided.length + ' of ' + all + ' winners are in.';
                if (decided.length && done) more.push('You: ' + you + '. Lunara Film: ' + film + '.' + (friend ? ' Your friend: ' + right(theirs) + '.' : ''));
                else if (decided.length && !over) more.push('Lunara Film: ' + film + ' right.');
            } else {
                if (friend) more.push('You and your friend agree on ' + same(mine, theirs) + '.');
                if (top) more.push('On your ballot, ' + top.film + ' wins ' + top.wins + ' Oscars.' + (top.wins > RECORD ? ' No film ever won more than ' + RECORD + '.' : top.wins === RECORD ? ' That ties the record.' : ''));
            }
            score.textContent = '';
            score.append(make('b', '', number), ' of ' + (locked() && !over ? decided.length : all));
            score.hidden = locked() && !decided.length;
            verdict.textContent = words;
            wins.textContent = more.join(' ');
            again.hidden = locked();
            share.hidden = !done;
            return number;
        }

        /**
         * Show the sheet.
         *
         * byKey  Whether the reader works with the keyboard.
         * first  Whether the last race was marked now: then the races that agree light up one after the other.
         */
        function show(byKey, fresh) {
            clear();
            project(null);
            phase = 'sheet';
            single = false;
            races.forEach(draw);
            const number = sum();
            root.classList.add('is-sheet');
            root.classList.remove('is-short');
            stage.hidden = true;
            result.hidden = sheet.hidden = false;
            open.hidden = true;
            sheet.classList.toggle('is-new', Boolean(fresh) && !calm.matches);
            if (fresh && !calm.matches && !locked()) {
                const figure = score.querySelector('b');
                let lights = 0;
                races.forEach(function (race, n) {
                    race.tile.style.setProperty('--n', n);
                    if (mine(race) !== house(race)) return;
                    context.timeout(function () { lights += 1; figure.textContent = lights; }, 500 + n * 90);
                });
                figure.textContent = number ? '0' : number;
            }
            if (root.getBoundingClientRect().top < 0) root.scrollIntoView({ block: 'start', behavior: calm.matches ? 'instant' : 'smooth' });
            if (byKey) verdict.focus({ preventScroll: true });
        }

        /** Open one race from the sheet, with the call and what Lunara Film says about it. */
        function look(n, byKey) {
            const own = nameOf(races[n], mine(races[n]));
            single = true;
            ask(n, byKey && !own);
            if (own || locked()) {
                phase = 'told';
                tell(own || races[n].call, byKey, false);
            }
            if (root.getBoundingClientRect().top < 0) root.scrollIntoView({ block: 'start', behavior: 'instant' });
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
            const message = 'My ' + facts.year + ' Oscar ballot' + (top ? ': ' + top.film + ' wins ' + top.wins + '.' : '.') + ' Mark yours, and see where we agree.';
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
            if (!locked() || document.hidden || !root.classList.contains('is-seen')) return;
            try {
                const answer = await window.fetch(facts.results, { signal: context.signal, cache: 'no-store' });
                if (!answer.ok) return;
                const now = (await answer.json()).winners;
                if (JSON.stringify(now) === JSON.stringify(winners)) return;
                races.forEach(function (race) { race.tile.classList.toggle('is-news', JSON.stringify(now[race.slug]) !== JSON.stringify(winners[race.slug])); });
                winners = now;
                if (phase === 'sheet') {
                    races.forEach(draw);
                    sum();
                    spoken.textContent = verdict.textContent + ' ' + wins.textContent;
                }
            } catch (error) { /* The next one comes in 20 seconds. */ }
        }

        /** The show begins while the page is open: the marks are final. */
        function lock() {
            copy.textContent = 'The show is on. All ballots are final, and each winner comes here.';
            days.hidden = true;
            if (phase !== 'sheet') show(false, false);
            follow();
            context.interval(follow, 20000);
        }

        /* ---- Start ------------------------------------------------------------------ */

        races.forEach(function (race) {
            if (nameOf(race, kept.marks[race.slug])) marked[race.slug] = kept.marks[race.slug];
            marks.append(document.createElement('li'));
        });
        const code = new URLSearchParams(window.location.search).get('ballot'), lost = Object.keys(kept.marks).length - Object.keys(marked).length;
        friend = unpack(code);
        if (friend) copy.textContent = 'A friend sent you a ballot. Mark yours, and see where you agree.';
        else if (facts.nominees && kept.letter && kept.letter !== facts.letter && lost) copy.textContent = 'The nominations are out. ' + (lost === 1 ? '1 of your marks is' : lost + ' of your marks are') + ' not nominated. Choose again.';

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
        root.style.setProperty('--stay', STAY + 'ms');

        const left = Math.ceil((facts.opens * 1000 - Date.now()) / 864e5);
        days.hidden = left < 1;
        days.append(make('b', '', left), left === 1 ? ' day' : ' days', make('span', '', ' to the show'));

        /** Light that reaches both edges of the screen. */
        const reach = function () {
            const box = inner.getBoundingClientRect(), full = window.getComputedStyle(root).clipPath !== 'none';
            root.style.setProperty('--ballot-left', full ? -box.left + 'px' : '0px');
            root.style.setProperty('--ballot-right', full ? box.right - document.documentElement.clientWidth + 'px' : '0px');
        };
        context.observe(new ResizeObserver(reach)).observe(inner);
        reach();

        context.on(stage, 'click', function (event) {
            const name = event.target.closest('.lunara-ballot-names button');
            if (name) choose(name, !event.detail);
            else if (phase === 'told' && !single && root.classList.contains('is-running') && !event.target.closest('button')) advance(false);
        });
        context.on(stage, 'pointerover', function (event) { if (event.pointerType === 'mouse') project(event.target.closest('.lunara-ballot-names button')); });
        context.on(stage, 'pointerleave', function () { project(null); });
        context.on(back, 'click', function (event) {
            if (phase === 'told') ask(at, !event.detail);
            else if (single) show(!event.detail, false);
            else ask(at - 1, !event.detail);
        });
        context.on(next, 'click', function (event) {
            const to = free(at);
            if (phase === 'told') advance(!event.detail);
            else if (to < 0 || to === at) show(!event.detail, false);
            else ask(to, !event.detail);
        });
        context.on(next, 'animationend', function () { if (phase === 'told') advance(false); });
        context.on(open, 'click', function (event) { show(!event.detail, false); });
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
        context.on(document, 'visibilitychange', follow);

        context.observe(new IntersectionObserver(function (entries) {
            root.classList.toggle('is-seen', entries[entries.length - 1].isIntersecting);
            follow();
        }, { rootMargin: '200px 0px' })).observe(root);

        const start = free(-1);
        if (locked()) lock();
        else {
            if (start >= 0) ask(start, false);
            else {
                show(false, false);
                if (root.hasAttribute('data-home') && !friend) { // Home is not the place for a ballot that is done.
                    root.classList.add('is-short');
                    sheet.hidden = true;
                    open.hidden = false;
                }
            }
            if (left < 2) context.timeout(lock, facts.opens * 1000 - Date.now());
        }
        if (friend || (code && window.location.hash === '#ballot')) root.scrollIntoView({ block: 'start', behavior: 'instant' });
    }

    window.LunaraApp.register('ballot', function (page, context) {
        page.querySelectorAll('[data-lunara-ballot]').forEach(function (root) { mount(root, context); });
    });
}());
