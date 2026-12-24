/*
 * Live names: the card of the people and the films that a text names.
 *
 * PHP marks the names (inc/live-names.php). The first mention of each one is a
 * door. A later mention only tells this script whom the reader reads about.
 *
 * Where the screen has room beside the text, one card stands there and follows
 * the reading. Everywhere else a tap opens the same card from below, and its
 * arrows move through the names of the text while the text moves along.
 *
 * The list of all names arrives when the first one comes near the screen.
 * Without this script, or without the list, a name stays the link that it is.
 */
(function () {
    'use strict';

    if (!window.LunaraApp || typeof HTMLDialogElement !== 'function' || !HTMLDialogElement.prototype.showModal) return;

    const LINE = 0.44;    // How far down the screen the reader reads.
    const CALM = 900;     // How long a card stays at least while the page moves, in milliseconds.
    const NARROW = 244;   // The narrowest card that can stand beside the text.
    const LOW = 520;      // The lowest window that has room for it.
    const LEAST = 260;    // The height that the card may take also where less is free. It then leaves early.
    const MOST = 20;      // Posters in one group.
    const LONG = 260;     // A sentence with more letters than this does not take the place of another one by itself.
    const still = window.matchMedia('(prefers-reduced-motion: reduce)');
    const SIGNS = {
        before: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>',
        after: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg>',
        shut: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>'
    };

    function clamp(value, low, high) { return Math.max(low, Math.min(high, value)); }
    function fill(text) {
        const values = arguments;
        return text.replace(/%(\d)\$s/g, function (all, n) { return values[n]; });
    }
    function count(pair, number, more) { return fill(pair[number === 1 ? 0 : 1], number, more); }
    /** A name or a title of the Oscar record with the apostrophe that a text has: "Schindler’s List". */
    function printed(words) { return words.replace(/'/g, '’'); }
    function stars(score) { return '★'.repeat(Math.floor(score)) + (score % 1 ? '½' : ''); }
    function make(tag, name, inside) {
        const node = document.createElement(tag);
        if (name) node.className = 'lunara-names-' + name;
        [].concat(inside || []).forEach(function (part) { if (part) node.append(part); });
        return node;
    }
    function button(name, label, press) {
        const node = make('button', name);
        node.type = 'button';
        if (label) node.setAttribute('aria-label', label);
        node.addEventListener('click', press);
        return node;
    }
    function link(name, address, inside) {
        const node = make('a', name, inside);
        node.href = address;
        return node;
    }

    /*
     * A finger is on the glass, or was there a moment ago. What arrives by itself
     * waits for it: Safari on an iPhone gives up a tap when a link comes into
     * view during that tap.
     */
    let pressed = false, lifted = -1000;
    const passive = { capture: true, passive: true };
    document.addEventListener('pointerdown', function (event) { pressed = event.pointerType !== 'mouse'; }, passive);
    ['pointerup', 'pointercancel'].forEach(function (type) {
        document.addEventListener(type, function (event) {
            if (event.pointerType === 'mouse') return;
            pressed = false;
            lifted = performance.now();
        }, passive);
    });
    function touched() { return pressed || performance.now() - lifted < 500; }

    /** Whether the reader has put the card beside the text away. */
    function away(value) {
        try {
            if (value === undefined) return window.localStorage.getItem('lunara-names') === 'away';
            if (value) window.localStorage.setItem('lunara-names', 'away');
            else window.localStorage.removeItem('lunara-names');
        } catch (error) { /* Private windows can refuse storage. The choice then lasts for this page. */ }
        return value;
    }

    function mount(holder, context) {
        const text = holder.parentElement;
        const says = JSON.parse(holder.dataset.says);
        const here = window.location.pathname;
        const marks = Array.from(text.querySelectorAll('[data-lunara-name]'), function (node) {
            return { node: node, id: node.dataset.lunaraName, y: NaN, at: NaN };
        });
        const doors = marks.filter(function (mark) { return mark.node.classList.contains('lunara-name'); });
        if (!doors.length) return;

        let list = null, voices = null;       // What the site holds, and the critic's sentences.
        const numbers = new Map();            // Key of a film => number of its review.
        let coming = null;

        let shown = '';                       // Whom the card shows.
        let trail = [];                       // The cards before it, for the way back.
        let speak = null;                     // Fills the critic's words of the card that shows.
        const told = new Map();               // Name => the reviews that have spoken about it on this page.

        /* ---- The list ----------------------------------------------------- */

        function get(address) {
            return window.fetch(address, { signal: context.signal }).then(function (answer) {
                if (!answer.ok) throw new Error('The list of names did not load: ' + answer.status);
                return answer.json();
            });
        }

        /** Resolves when the card can show. The sentences may still be on their way. */
        function load() {
            if (coming) return coming;
            const sentences = get(holder.dataset.lines).then(function (all) {
                voices = all;
                if (speak) speak(-1);
            }, function () { voices = {}; /* The card then shows the headlines of the reviews. */ });
            coming = get(holder.dataset.lunaraLiveNames).then(function (all) {
                all.reviews.forEach(function (review, number) { if (!numbers.has(review[7])) numbers.set(review[7], number); });
                list = all;
                // Most connections bring both at the same time.
                return Promise.race([sentences, new Promise(function (go) { context.timeout(go, 250); })]);
            });
            coming.catch(function () { coming = null; });
            return coming;
        }

        /* ---- The card ----------------------------------------------------- */

        function picture(address, more) {
            const image = make('img');
            image.alt = '';
            image.decoding = 'async';
            if (more) image.srcset = more;
            image.src = address;
            return image;
        }

        function poster(path, size) {
            if (path.charAt(0) !== '/') return picture(path);
            return size === 'small'
                ? picture(list.tmdb + 'w185' + path, list.tmdb + 'w185' + path + ' 1x, ' + list.tmdb + 'w342' + path + ' 2.5x')
                : picture(list.tmdb + 'w342' + path, list.tmdb + 'w342' + path + ' 1x, ' + list.tmdb + 'w500' + path + ' 2x');
        }

        /** The review that says most about someone: a sentence that begins with the name and has a good length, then the best score. */
        function best(places, said) {
            const weight = function (r) {
                const words = said[r] || '', at = words.indexOf('|');
                return (words ? 20 : 0) + (at >= 0 && at < 28 ? 10 : 0) + (words.length > 59 && words.length <= LONG ? 10 : 0) + list.reviews[r][2];
            };
            return places.reduce(function (a, b) { return a < 0 || weight(b) > weight(a) ? b : a; }, -1);
        }

        /** The people whom the most of these reviews name as well. */
        function company(id, places, least) {
            const met = [];
            Object.keys(list.people).forEach(function (name) {
                if (name === id) return;
                const person = list.people[name];
                const times = person[0].concat(person[1]).filter(function (r) { return places.has(r); }).length;
                if (times >= least) met.push([name, times, person[0].length * 2 + person[1].length]);
            });
            return met.sort(function (a, b) { return b[1] - a[1] || b[2] - a[2]; }).slice(0, 4).map(function (one) { return one[0]; });
        }

        function names(all) {
            return all.map(function (name) {
                const door = button('go', '', function () { go(name); });
                door.textContent = printed(name);
                return door;
            });
        }

        /** The words with the name in them set off from the rest. The list marks it: "|Nolan| cuts". */
        function lit(words) {
            return words.split('|').map(function (part, n) { return n === 1 ? make('b', '', part) : part; });
        }

        /** The card of a person, or of a film. When the reading brings them back, another review speaks about them. */
        function draw(id, next) {
            const person = list.people[id];
            const row = person || list.films[id] || [];
            const own = person || !numbers.has(id) ? -1 : numbers.get(id);
            const review = list.reviews[own];
            const elsewhere = function (r) { return r !== own && list.reviews[r][3] !== here; };
            const directed = person ? row[0] : [];
            const made = directed.filter(elsewhere).sort(function (a, b) { return list.reviews[b][1] - list.reviews[a][1]; });
            const named = (row[1] || []).filter(elsewhere);
            const stories = (row[2] || []).filter(function (a) { return list.articles[a][1] !== here; });
            const oscars = row[person ? 5 : 3] || [];
            const name = printed(person ? id : review ? review[0] : row[4]);
            const year = person ? 0 : review ? review[1] : row[5];
            const card = make('div', 'card');
            const tabs = new Map();           // Number of a review => the poster that picks it.

            /* The head: a picture, the name, and the facts. */
            const face = person ? list.faces[row[4]] || '' : review ? review[5] : row[6] || '';
            const head = make('div', 'head');
            if (face) {
                const frame = own >= 0 ? button('picture', name, function () { speak(own); }) : make('div', 'picture');
                const image = person ? picture(face) : poster(face, 'large');
                image.addEventListener('error', function () { frame.remove(); });
                frame.append(image);
                if (own >= 0) tabs.set(own, frame);
                head.append(frame);
            }
            const title = make('div', 'title', name);
            title.setAttribute('role', 'heading');
            title.setAttribute('aria-level', '2');
            title.tabIndex = -1;
            const facts = make('div', 'facts');
            const fact = function (kind, parts) {
                const line = make('p', kind);
                parts.filter(Boolean).forEach(function (part, n) { line.append(n ? '\u00a0· ' : '', part); });      // The dot ends a line. It never starts one.
                if (line.firstChild) facts.append(line);
            };
            if (person) {
                const scores = directed.map(function (r) { return list.reviews[r][2]; }).filter(Boolean);
                const average = scores.reduce(function (sum, score) { return sum + score; }, 0) / scores.length;
                fact('fact', directed.length
                    ? [count(says.films, directed.length), scores.length > 1 && fill(says.average, average.toFixed(1))]
                    : [named.length && count(says.named, named.length), stories.length && count(says.articles, stories.length)]);
            } else {
                const by = review ? review[6].split(/ (?:&|and) |, /).filter(function (one) { return list.people[one]; }) : [];
                fact('fact', [year ? String(year) : '', by.length && make('span', '', [fill(says.by, '')].concat(names(by)))]);
                if (review && review[2]) {
                    const score = make('span', 'stars', stars(review[2]));
                    score.setAttribute('role', 'img');
                    score.setAttribute('aria-label', fill(says.stars, review[2]));
                    fact('fact', [score]);
                }
            }
            if (oscars.length) fact('oscars', [oscars[1] ? count(says.won, oscars[1], oscars[0]) : count(says.nominated, oscars[0])]);
            head.append(make('div', 'who', [title, facts]));
            card.append(head);

            /* What the critic says, and the posters of the reviews that say it. */
            const places = made.concat(named);
            let picked = -1;
            const quote = make('p', 'quote'), source = link('source', here, [make('span', 'stars'), make('span', 'read')]);
            const voice = make('div', 'voice', [quote, source]);
            speak = function (r, more) {
                const said = voices && voices[id] || {}, before = told.get(id) || [];
                const first = picked < 0;
                if (r < 0 && more && before.length) {
                    const able = places.filter(function (one) { return said[one] && said[one].length <= LONG; });
                    const open = able.filter(function (one) { return before.indexOf(one) < 0; });
                    if (!open.length) before.splice(0, before.length - 1);      // All have spoken. They start again.
                    r = best(open.length ? open : able.filter(function (one) { return one !== before[0]; }), said);
                }
                if (r < 0) r = before.length ? before[before.length - 1] : own >= 0 ? own : best(places, said);
                if (r < 0) return;
                if (voices && r !== before[before.length - 1]) told.set(id, before.concat(r));
                const one = list.reviews[r], words = said[r] || '';
                if (r === picked && words === quote.dataset.words) return;
                picked = r;
                quote.dataset.words = words;
                quote.classList.toggle('is-headline', !words);
                quote.replaceChildren.apply(quote, words ? lit(words) : [one[4]]);
                quote.hidden = !words && !one[4];
                source.href = one[3];
                source.firstChild.textContent = one[2] ? stars(one[2]) : '';
                source.lastChild.textContent = fill(says.read, one[0]);
                tabs.forEach(function (tab, number) { tab.setAttribute('aria-pressed', String(number === r)); });
                const tab = tabs.get(r);
                if (tab && tab.parentElement.scrollWidth) center(tab);
                if (!first && !still.matches) voice.animate([{ opacity: 0.01, transform: 'translateY(6px)' }, { opacity: 1, transform: 'none' }], { duration: 260, easing: 'ease-out' });
                if (!first) fit();
            };
            if (own >= 0 || places.length) card.append(voice);
            const strip = make('div', 'strip');
            [[says.directed, made], [says['in'], named]].forEach(function (group) {
                if (!group[1].length) return;
                const row = make('div', 'posters');
                group[1].slice(0, MOST).forEach(function (r, n) {
                    const film = list.reviews[r];
                    const tab = button('poster', film[0] + (film[2] ? ', ' + fill(says.stars, film[2]) : ''), function () { speak(r); });
                    tab.style.setProperty('--n', Math.min(n, 8));
                    tab.append(film[5] ? poster(film[5], 'small') : make('span', 'untitled', film[0]), make('span', 'stars', film[2] ? stars(film[2]) : ''));
                    tabs.set(r, tab);
                    row.append(tab);
                });
                const label = make('p', 'label', group[0]);
                label.append(make('span', '', String(group[1].length)));
                strip.append(make('div', 'group', [label, row]));
            });
            if (strip.firstChild) card.append(strip);

            /* The Oscar record. */
            if (oscars.length) {
                const rows = make('ul', 'record');
                (person ? oscars[2] : oscars[2].map(function (race) { return ['', race, '', 1]; })).forEach(function (entry) {
                    const line = make('li', '', [entry[0] && make('span', 'year', entry[0]), make('span', '', [entry[1], entry[2] && ', ', entry[2] && make('i', '', printed(entry[2]))])]);
                    if (entry[3]) {
                        line.className = 'is-won';
                        line.append(make('span', 'won', says.winner));
                    }
                    rows.append(line);
                });
                if (rows.firstChild) card.append(rows);
            }

            /* The articles, by date. */
            if (stories.length) {
                const day = new Intl.DateTimeFormat(document.documentElement.lang || 'en-US', { year: 'numeric', month: 'short', day: 'numeric', timeZone: 'UTC' });
                const rows = make('ul', 'stories');
                stories.slice(0, 5).forEach(function (a) {
                    const story = list.articles[a];
                    rows.append(make('li', '', link('story', story[1], [make('span', 'day', day.format(new Date(story[2] + 'T00:00:00Z'))), make('span', '', story[0])])));
                });
                card.append(make('div', 'journal', [make('p', 'label', person ? says.journal : says.story), rows]));
            }

            /* The next steps. */
            const near = person ? company(id, new Set(directed.concat(row[1])), 2) : own >= 0 ? company(id, new Set([own]), 1) : [];
            if (near.length) card.append(make('div', 'with', [make('p', 'label', person ? says['with'] : says.inside), make('p', 'near', names(near))]));
            const code = person ? row[4] : /^tt/.test(id) && oscars.length ? id : '';
            if (person && row[3] && row[3].indexOf('/oscars/') !== 0) card.append(link('more', row[3], fill(says.archive, name)));
            if (code) card.append(link('more', '/oscars/' + (person ? 'name' : 'title') + '/' + code + '/', says.record));

            speak(-1, next);
            return card;
        }

        /** Bring a poster into view inside its row, without a move of the page. */
        function center(tab) {
            const row = tab.closest('.lunara-names-strip');
            if (!row) return;
            const a = tab.getBoundingClientRect(), b = row.getBoundingClientRect();
            if (a.left < b.left || a.right > b.right) row.scrollBy({ left: a.left - b.left - 40, behavior: still.matches ? 'auto' : 'smooth' });
        }

        /* ---- What holds the card ------------------------------------------ */

        const stage = make('div', 'stage');
        const back = button('back', '', function () { const id = trail.pop(); show(id, -1); });
        const place = make('p', 'place');
        const before = button('tool', '', function () { step(-1); });
        const after = button('tool', '', function () { step(1); });
        const shut = button('tool', '', function () { if (sheet.open) lower(); else putAway(true); });
        before.innerHTML = SIGNS.before + '<span></span>';
        after.innerHTML = '<span></span>' + SIGNS.after;
        shut.innerHTML = SIGNS.shut;
        shut.classList.add('lunara-names-shut');
        const bar = make('div', 'bar', [back, shut]);
        const steps = make('div', 'steps', [before, place, after]);
        const inner = make('div', 'inner', [bar, stage, steps]);

        const aside = make('aside', 'aside');          // Beside the text.
        const spine = make('div', 'spine');            // The line between the text and the card, with a tick for each mention.
        const pin = make('i', 'pin');
        const roll = make('div', 'roll');              // On a large screen: all names of the text, on its other side.
        const credits = make('div', 'credits', doors.map(function (door) {
            const line = button('credit', '', function () { visit(door, now && door.y < now.y ? -1 : 1); });
            line.textContent = door.node.textContent;
            line.tabIndex = -1;
            return line;
        }));
        roll.append(credits);
        const sheet = make('dialog', 'sheet');         // From below.
        const again = button('again', '', function () { putAway(false); });
        again.textContent = says.show;
        aside.setAttribute('aria-label', says.names);
        sheet.setAttribute('aria-label', says.names);
        spine.setAttribute('aria-hidden', 'true');
        roll.setAttribute('aria-hidden', 'true');       // The same names are links in the text.
        context.cleanup(function () { [aside, spine, roll, sheet, again].forEach(function (node) { node.remove(); }); });

        let covers = 0;       // The height of the sheet when it stands still.

        /** Put a card in place of the one that shows. It comes from the side the reader moves to. */
        function show(id, way, next) {
            const old = Array.from(stage.children), card = draw(id, next);
            const focused = stage.contains(document.activeElement), was = stage.offsetHeight;
            shown = id;
            stage.append(card);
            const visible = doors.filter(there);
            const number = visible.findIndex(function (door) { return door.id === id; });
            steps.hidden = number < 0 || visible.length < 2;
            place.textContent = fill(says.place, number + 1, visible.length);
            [[before, visible[number - 1], says.before], [after, visible[number + 1], says.after]].forEach(function (one) {
                const name = one[1] ? one[1].node.textContent : '';
                one[0].disabled = !name;
                one[0].querySelector('span').textContent = name;
                one[0].setAttribute('aria-label', one[2] + (name ? ': ' + name : ''));
            });
            back.hidden = !trail.length;
            inner.classList.toggle('has-back', Boolean(trail.length));
            if (trail.length) back.textContent = fill(says.back, title(trail[trail.length - 1]));
            old.forEach(function (one) {
                one.inert = true;
                if (still.matches) { one.remove(); return; }
                // It keeps its place on the screen, but the new card sets the height.
                Object.assign(one.style, { position: 'absolute', top: one.offsetTop - stage.scrollTop + 'px', left: one.offsetLeft + 'px', width: one.offsetWidth + 'px' });
                one.animate([{ opacity: 1, transform: 'none' }, { opacity: 0, transform: 'translateY(' + -10 * way + 'px)' }], { duration: 170, easing: 'ease-in', fill: 'forwards' }).finished.then(function () { one.remove(); }, function () { one.remove(); });
            });
            if (!still.matches) card.animate([{ opacity: 0.01, transform: 'translateY(' + 14 * way + 'px)' }, { opacity: 1, transform: 'none' }], { duration: 340, delay: old.length ? 110 : 0, easing: 'cubic-bezier(.2,.7,.2,1)', fill: 'backwards' });
            if (focused) card.querySelector('.lunara-names-title').focus({ preventScroll: true });
            stage.scrollTop = 0;
            fit();
            // The sheet grows and shrinks with its cards. Its lower edge, with the steps, stays where the thumb is.
            covers = sheet.offsetHeight;
            if (sheet.open && old.length && !still.matches) stage.animate([{ height: was + 'px' }, { height: stage.offsetHeight + 'px' }], { duration: 300, easing: 'cubic-bezier(.2,.8,.2,1)' });
        }

        function title(id) { return printed(list.people[id] ? id : numbers.has(id) ? list.reviews[numbers.get(id)][0] : (list.films[id] || [])[4] || ''); }

        /** From the card to the card of someone else. */
        function go(id) {
            if (id === shown) return;
            trail.push(shown);
            hold(0.5);
            show(id, 1);
        }

        /** To the name before or after this one in the text. The text moves along. */
        function step(way) {
            const visible = doors.filter(there);
            const at = visible.findIndex(function (door) { return door.id === shown; });
            if (at >= 0 && visible[at + way]) visit(visible[at + way], way);
        }

        function visit(door, way) {
            trail = [];
            hold(0.5);
            if (sheet.open) light(door);
            else {
                now = wish = door;
                point(door);
                aim = clamp(door.y - window.innerHeight * LINE, 0, document.documentElement.scrollHeight - window.innerHeight);
            }
            if (door.id !== shown) show(door.id, way);
            aim = NaN;
            reveal(door, true);
        }

        /** A name behind the gate of a review with spoilers has no place on the page yet. */
        function there(mark) { return mark.y === mark.y; }

        let lamp = null;
        function light(mark) {
            if (lamp === mark) return;
            if (lamp) lamp.node.classList.remove('is-now');
            lamp = mark;
            if (mark) mark.node.classList.add('is-now');
        }

        /* ---- From below --------------------------------------------------- */

        function raise(door) {
            aside.classList.remove('is-on');
            shut.setAttribute('aria-label', says.close);
            sheet.append(inner);
            if (!sheet.isConnected) document.body.append(sheet);
            light(door);
            sheet.showModal();
            show(door.id, 1);
            if (!still.matches) sheet.animate([{ transform: 'translateY(100%)' }, { transform: 'none' }], { duration: 360, easing: 'cubic-bezier(.2,.8,.2,1)' });
            reveal(door, false);
        }

        /** Take the sheet down, from where the finger left it. */
        function lower(from) {
            const done = function () {
                sheet.style.transform = '';
                sheet.close();
            };
            if (still.matches) { done(); return; }
            sheet.animate([{ transform: 'translateY(' + (from || 0) + 'px)' }, { transform: 'translateY(100%)' }], { duration: 220, easing: 'ease-in', fill: 'forwards' }).finished.then(function (move) { done(); move.cancel(); }, done);
        }

        context.on(sheet, 'cancel', function (event) { event.preventDefault(); lower(); });
        context.on(sheet, 'close', function () {
            const door = lamp;
            light(null);
            trail = [];
            shown = '';
            if (door) door.node.focus({ preventScroll: true });
            follow();
        });
        context.on(sheet, 'click', function (event) { if (event.target === sheet) lower(); });

        /* A finger pulls the sheet down by its bar. */
        let pull = null;
        context.on(bar, 'pointerdown', function (event) {
            if (!sheet.open || event.target.closest('button')) return;
            pull = { y: event.clientY, at: performance.now(), by: 0 };
            bar.setPointerCapture(event.pointerId);
        });
        context.on(bar, 'pointermove', function (event) {
            if (!pull) return;
            pull.by = Math.max(0, event.clientY - pull.y);
            sheet.style.transform = 'translateY(' + pull.by + 'px)';
        });
        ['pointerup', 'pointercancel'].forEach(function (type) {
            context.on(bar, type, function () {
                if (!pull) return;
                const by = pull.by, fast = by / Math.max(1, performance.now() - pull.at) > 0.5;
                pull = null;
                if (by > 90 || (by > 24 && fast)) { lower(by); return; }
                sheet.style.transform = '';
                if (by && !still.matches) sheet.animate([{ transform: 'translateY(' + by + 'px)' }, { transform: 'none' }], { duration: 200, easing: 'ease-out' });
            });
        });

        /** Move the text so that a name stands where the reader sees it. */
        function reveal(door, always) {
            const top = edge() + 16, low = window.innerHeight - (sheet.open ? covers + 16 : 0);
            const y = door.y - window.scrollY, goal = sheet.open ? top + (low - top) * 0.5 : window.innerHeight * LINE;
            if (!always && y > top + 14 && y < low - 24) return;
            window.scrollBy({ top: y - goal, behavior: still.matches ? 'auto' : 'smooth' });
        }

        /* ---- Beside the text ---------------------------------------------- */

        const rail = (text.closest('article') || document).querySelector('.lunara-review-single-rail-sticky');
        let top = 0, bottom = 0;              // Where the text stands on the page.
        let wide = false;                     // Whether a card has room beside it.
        let high = 0, tall = 240;             // Where the card stands on the screen, and its height.
        let rooms = [], room = null;          // The free places beside the text, between wide pictures and other boxes, and the one where the card is: [top, bottom].
        let moving = 0;                       // The card goes from one place to the next one.
        let aim = NaN;                        // Where the page will stand after a step to another name.
        let left = [];                        // What stands in the way of the credits: [top, bottom].
        let far = false;                      // Whether the other side of the text has room for the credits.
        let now = null, wish = null;          // The mention at the reader's eye, and the one that waits for its turn.
        let turned = 0, waiting = 0;
        let held = null;                      // Where the reader took the card in hand, and how far they may scroll before it follows again.

        /** The lower edge of a header that stays on the screen. */
        function edge() {
            const header = document.querySelector('.lunara-header');
            return header && /fixed|sticky/.test(window.getComputedStyle(header).position) ? Math.max(0, header.getBoundingClientRect().bottom) : 0;
        }

        function measure() {
            const box = text.getBoundingClientRect(), up = window.scrollY, view = document.documentElement.clientWidth;
            top = box.top + up;
            bottom = box.bottom + up;
            marks.forEach(function (mark) {
                const line = mark.node.getClientRects()[0];
                mark.y = line ? line.top + up + line.height / 2 : NaN;
                // The eye comes to it a little later when it stands farther along its line.
                mark.at = line ? mark.y + line.height * clamp((line.left - box.left) / box.width, 0, 1) : NaN;
            });
            const gap = clamp(view * 0.032, 40, 84), space = view - box.right - gap - clamp(view * 0.02, 14, 60);
            wide = space >= NARROW && window.innerHeight >= LOW;
            // Those boxes follow the reader on their own. With the card, they stay at the top.
            if (rail) rail.classList.toggle('is-settled', Boolean(wide && list && !away()));
            if (!wide) {
                aside.classList.remove('is-on');
                aside.inert = true;
                spine.remove();
                roll.remove();
                return;
            }
            const width = Math.min(space, clamp(view * 0.27, NARROW, Math.max(620, view * 0.2)));
            high = edge() + clamp(window.innerHeight * 0.045, 20, 56);
            [aside, again].forEach(function (node) {
                node.style.setProperty('--names-left', box.right + gap + 'px');
                node.style.setProperty('--names-top', high + 'px');
            });
            aside.style.setProperty('--names-width', width + 'px');
            spine.style.setProperty('--names-left', box.right + gap / 2 + 'px');
            spine.style.setProperty('--names-half', gap / 2 + 'px');
            spine.style.top = top + 'px';
            spine.style.height = box.height + 'px';
            const from = box.right + 12, to = box.right + gap + width;
            const walls = Array.from(rail ? rail.children : []).concat(Array.from(text.children)).map(function (node) {
                const place = node.getBoundingClientRect();
                return place.height && place.right >= from && place.left <= to ? [place.top + up - 24, place.bottom + up + 28] : null;
            }).filter(Boolean).sort(function (a, b) { return a[0] - b[0]; });
            let free = top;
            rooms = [];
            walls.concat([[bottom, bottom]]).forEach(function (wall) {
                if (wall[0] - free > 160) rooms.push([free, wall[0]]);
                free = Math.max(free, wall[1]);
            });
            room = spot(now);
            far = doors.length > 2 && box.left - gap > 380;
            if (far) {
                roll.style.setProperty('--names-side', view - box.left + gap + 'px');
                left = Array.from(text.children).map(function (node) {
                    const place = node.getBoundingClientRect();
                    return place.height && place.left < box.left - 12 ? [place.top + up, place.bottom + up] : null;
                }).filter(Boolean);
                doors.forEach(function (door, n) { credits.children[n].hidden = !there(door); });
            } else roll.remove();
            const ticks = marks.filter(there).map(function (mark) {
                const tick = make('i', 'tick');
                tick.style.top = mark.y - top + 'px';
                if (mark.node.classList.contains('lunara-name')) tick.classList.add('is-door');
                return tick;
            });
            spine.replaceChildren.apply(spine, ticks.concat(pin));
            fit();
            follow();
        }

        /** The free place beside a name, or the next one down. */
        function spot(mark) { return mark && rooms.find(function (one) { return one[1] > mark.y; }) || null; }

        /** Leave out the least important parts until the card fits: on the screen, and above what comes next beside the text. */
        function fit() {
            const card = stage.lastElementChild;
            if (!card) return;
            card.className = 'lunara-names-card';
            if (sheet.open) return;
            const here = spot(now), up = aim === aim ? aim : window.scrollY;
            const most = Math.min(window.innerHeight - high - 24, here ? Math.min(here[1] - here[0], Math.max(LEAST, here[1] - Math.max(here[0], up + high))) : Infinity);
            for (let level = 1; level < 8 && inner.offsetHeight > most; level++) card.classList.add('is-less-' + level);
            tall = inner.offsetHeight;
            stand();
        }

        /**
         * The card stays on the screen, but it comes with the first line beside its
         * place and leaves with the last one. Returns where it stands on the page.
         */
        function stand() {
            if (!room) return NaN;
            const free = window.scrollY + high, from = clamp(free, room[0], Math.max(room[0], room[1] - tall));
            aside.classList.toggle('is-docked', from !== free);
            aside.style.top = from === free ? '' : from + 'px';
            return from;
        }

        function hold(reach) { held = { y: window.scrollY, reach: reach * window.innerHeight }; }
        function holds() {
            if (held && Math.abs(window.scrollY - held.y) > held.reach) held = null;
            return held || inner.contains(document.activeElement);
        }

        /** Find the mention at the reader's eye, and see whether the card can stand where it should. */
        function follow() {
            if (!list || sheet.open) return;
            const up = window.scrollY, line = up + window.innerHeight * LINE;
            if (!wide) {
                // No card stands beside the text, but the name that the reader comes to still lights up.
                light(doors.filter(function (door) { return door.at <= line; }).pop() || null);
                return;
            }
            const live = marks.filter(there);
            let at = null;
            live.some(function (mark) {
                if (mark.at > line) return true;
                at = mark;
                return false;
            });
            if (!at && live.length && live[0].y < up + window.innerHeight * 0.86) at = live[0];

            if (moving) return;
            if (spot(at) !== room) {
                // It fades where it is, and comes back in the other place.
                if (aside.classList.contains('is-on') && !still.matches) {
                    aside.classList.remove('is-on');
                    moving = context.timeout(function () { moving = 0; room = null; follow(); }, 240);
                    return;
                }
                room = spot(at);
            }
            const from = stand(), to = from + tall;
            const can = at && room && to <= room[1] + 1 && to > up + high + 80 && from < up + window.innerHeight * 0.8;
            const on = can && !away();
            if (can && !on && !again.isConnected) document.body.append(again);
            again.classList.toggle('is-on', Boolean(can && !on));
            const above = up + window.innerHeight * 0.16, below = up + window.innerHeight * 0.76;
            roll.classList.toggle('is-on', Boolean(on && far && now && top < above && bottom > below && left.every(function (wall) { return wall[1] < above || wall[0] > below; })));
            if (!on) {
                aside.classList.remove('is-on');
                aside.inert = true;
                spine.classList.remove('is-on');
                if (now) { light(null); now = wish = null; }
                return;
            }
            if (at !== wish) {
                wish = at;
                window.clearTimeout(waiting);
                waiting = context.timeout(turn, Math.max(90, turned + CALM - performance.now()));
            }
            if (now) arrive();
        }

        function arrive() {
            if (aside.classList.contains('is-on')) return;
            if (touched()) { context.timeout(follow, 300); return; }
            aside.inert = false;
            aside.classList.add('is-on');
            spine.classList.add('is-on');
        }

        /** Show the mention that waits. */
        function turn() {
            if (!wish || sheet.open) return;
            if (touched() && wish.id !== shown) { waiting = context.timeout(turn, 200); return; }
            if (holds()) { wish = null; return; }
            const way = now && wish.y < now.y ? -1 : 1, moved = now && now !== wish;
            now = wish;
            if (inner.parentElement !== aside) {
                aside.append(inner);
                shut.setAttribute('aria-label', says.hide);
            }
            if (!aside.isConnected) document.body.append(spine, aside);
            if (far && !roll.isConnected) document.body.append(roll);
            if (now.id !== shown) {
                trail = [];
                show(now.id, way, true);
            } else if (moved) speak(-1, true);
            turned = performance.now();
            point(now);
            ahead();
            context.frame(follow);
        }

        /** The name in the text, the tick beside it, and its line in the credits. */
        function point(mark) {
            light(mark);
            pin.style.transform = 'translateY(' + (mark.y - top) + 'px)';
            let at = 0;
            doors.forEach(function (door, n) {
                const line = credits.children[n];
                line.classList.toggle('is-now', door.id === mark.id);
                if (door.id === mark.id) credits.style.setProperty('--at', at);
                if (!line.hidden) at++;
            });
        }

        /** Fetch the portraits of the next two names, so that their cards come with a face. */
        function ahead() {
            const at = marks.indexOf(now);
            marks.slice(at + 1, at + 4).forEach(function (mark) {
                const person = list.people[mark.id], face = person && list.faces[person[4]];
                if (face && !mark.fetched) { mark.fetched = new Image(); mark.fetched.src = face; }
            });
        }

        function putAway(value) {
            away(value);
            light(null);
            now = wish = null;
            measure();
        }

        /* ---- The names in the text ---------------------------------------- */

        let resting = 0;      // The mouse that rests on a name.
        function open(door, event) {
            window.clearTimeout(resting);
            light(door);     // The list can still be on its way.
            load().then(function () {
                measure();
                if (wide && aside.classList.contains('is-on')) {
                    trail = [];
                    hold(0.5);
                    now = wish = door;
                    if (door.id !== shown) show(door.id, 1);
                    point(door);
                    // A keyboard goes on to the card. A mouse finds its own way.
                    if (!event.detail) stage.lastElementChild.querySelector('.lunara-names-title').focus({ preventScroll: true });
                    return;
                }
                raise(door);
            }, function () {
                light(null);
                if (door.node.href) window.location.assign(door.node.href);
            });
        }

        doors.forEach(function (door) {
            const node = door.node;
            node.classList.add('is-live');
            node.setAttribute('data-no-swup', '');
            node.setAttribute('aria-haspopup', 'dialog');
            if (!node.href) {
                node.setAttribute('role', 'button');
                node.tabIndex = 0;
                context.on(node, 'keydown', function (event) {
                    if (event.key !== 'Enter' && event.key !== ' ') return;
                    event.preventDefault();
                    open(door, { detail: 0 });
                });
            }
            context.on(node, 'click', function (event) {
                if (event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
                event.preventDefault();
                open(door, event);
            });
        });

        /* A mouse that rests on a name asks for its card. */
        marks.forEach(function (mark) {
            context.on(mark.node, 'pointerenter', function (event) {
                if (event.pointerType !== 'mouse') return;
                window.clearTimeout(resting);
                resting = context.timeout(function () {
                    if (!wide || !list || sheet.open || !aside.classList.contains('is-on') || mark === now) return;
                    const way = now && mark.y < now.y ? -1 : 1;
                    now = wish = mark;
                    hold(0.12);
                    if (mark.id !== shown) { trail = []; show(mark.id, way); }
                    point(mark);
                }, 130);
            });
            context.on(mark.node, 'pointerleave', function () { window.clearTimeout(resting); });
        });
        context.on(aside, 'pointermove', function () { if (!held) hold(0.25); }, { passive: true });
        context.on(document, 'keydown', function (event) {
            if (event.key !== 'Escape' || !aside.contains(document.activeElement)) return;
            held = null;
            if (lamp) lamp.node.focus({ preventScroll: true });
        });

        /* ---- When the page moves or changes ------------------------------- */

        let queued = false;
        const once = function (work) {
            return function () {
                if (queued) return;
                queued = true;
                context.frame(function () { queued = false; work(); });
            };
        };
        context.on(window, 'scroll', once(follow), { passive: true });
        const watch = context.observe(new ResizeObserver(function () { context.frame(measure); }));
        watch.observe(text);
        watch.observe(document.body);
        context.on(window, 'resize', function () { context.frame(measure); }, { passive: true });

        const thrifty = navigator.connection && navigator.connection.saveData;
        measure();
        if (thrifty) return;
        const near = context.observe(new IntersectionObserver(function (seen) {
            if (!seen.some(function (one) { return one.isIntersecting; })) return;
            near.disconnect();
            const start = function () { load().then(function () { measure(); }, function () { /* The names stay links. */ }); };
            if (window.requestIdleCallback) window.requestIdleCallback(start, { timeout: 1500 });
            else context.timeout(start, 300);
        }, { rootMargin: '80% 0px' }));
        near.observe(doors[0].node);
    }

    window.LunaraApp.register('live-names', function (page, context) {
        page.querySelectorAll('[data-lunara-live-names]').forEach(function (holder) { mount(holder, context); });
    });
}());
