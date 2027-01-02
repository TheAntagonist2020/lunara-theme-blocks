/*
 * The Oscar Desk: all Oscar predictions on one screen (see inc/oscar-desk.php).
 *
 * A race opens on the posters of its names. One tap makes a name the pick. Another
 * name is found by its title or by a person, and its number, poster and picture come
 * with it. Nothing leaves this page until "Save": then all changes go out together,
 * and each place on the site that shows a pick reads the same posts.
 *
 * The page hands over its state. A test or a preview can also hand over the 3 questions
 * that the screen asks the site, and answer them (window.LunaraOscarDesk).
 */
(function () {
    'use strict';

    const root = document.querySelector('.lunara-oscar-desk');
    const desk = window.LunaraOscarDesk;
    if (!root || !desk) return;

    const copy = function (value) { return JSON.parse(JSON.stringify(value)); };
    const SURE = desk.sure; // The words that the wall uses too.
    const ask = desk.ask || {
        find: function (words, race) { return get('find', { words: words, race: race }); },
        film: function (film, race) { return get('film', { film: film, race: race }); },
        save: function (race) { return window.wp.apiFetch({ path: desk.path, method: 'POST', data: race }); },
    };

    let saved = copy(desk.state), work = copy(desk.state);
    const films = new Map(); // What the site said about a film in a race. One answer has its people and its stills.
    const pictured = new WeakSet(); // New picks that already asked for a picture.
    let open = '', adding = false, half = null, busy = '', asked = 0, typing = 0;

    function get(what, args) {
        return window.wp.apiFetch({ path: desk.path + '/' + what + '?' + new URLSearchParams(args) });
    }

    function film(name, race) {
        const number = name.tt || String(name.tm || ''), key = number + ' ' + race;
        if (!number) return Promise.resolve({ tt: '', people: [], stills: [] });
        if (!films.has(key)) {
            films.set(key, ask.film(number, race));
            films.get(key).catch(function () { films.delete(key); }); // The next try asks again.
        }
        return films.get(key);
    }

    /** An element. `on*` is a listener, `class` and the others are attributes; null and false leave one out. */
    function h(tag, props) {
        const node = document.createElement(tag);
        Object.entries(props || {}).forEach(function (entry) {
            const name = entry[0], value = entry[1];
            if (value === null || value === undefined || value === false) return;
            if (name.slice(0, 2) === 'on') node.addEventListener(name.slice(2), value);
            else if (name === 'value') node.value = value;
            else node.setAttribute(name, value === true ? '' : value);
        });
        Array.prototype.slice.call(arguments, 2).flat(3).forEach(function (child) {
            if (child !== null && child !== undefined && child !== false && child !== '') node.append(child);
        });
        return node;
    }

    const at = function (slug, state) { return (state || work).races.find(function (race) { return race.slug === slug; }); };
    const plain = function (words) { return String(words || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim(); };
    /** The last name of one is enough, as in lunara_ballot_place(): "Ruth De Jong", and "Ruth De Jong and Claire Kaufman". */
    const same = function (a, b) {
        const one = plain(a.person).split(' '), other = plain(b.person).split(' ');
        if (/^“/.test(a.person) && /^“/.test(b.person) && plain(a.person) !== plain(b.person)) return false; // 2 songs of 1 film.
        return (a.tt && b.tt ? a.tt === b.tt : plain(a.film) === plain(b.film))
            && (!a.person || !b.person || other.includes(one[one.length - 1]) || one.includes(other[other.length - 1]));
    };
    /** In a race for people, a pick that has only its film is none of the 2 actors of that film. */
    const shown = function (race, a, b) { return same(a, b) && (race.of === 'film' || Boolean(a.person) === Boolean(b.person)); };
    const large = function (race, name) { return race.of !== 'film' && name.person ? name.person : name.film; };
    const small = function (race, name) { return race.of !== 'film' && name.person ? name.film : name.person; };
    const changed = function (race) { return JSON.stringify(race.calls) !== JSON.stringify(at(race.slug, saved).calls); };
    const changes = function () { return work.races.filter(changed); };
    const poster = function (name, alt) { return name.poster ? h('img', { src: name.poster, alt: alt ? name.film : '', loading: 'lazy', decoding: 'async' }) : h('span', { class: 'is-title' }, name.film); };

    /* ------------------------------------------------------------ All races ---- */

    function drawRaces() {
        const list = root.querySelector('.lunara-desk-races');
        list.replaceChildren.apply(list, work.races.map(function (race) {
            const call = race.calls[0], more = race.calls.length - 1;
            const lost = call && call.nominated === false;
            return h('button', {
                type: 'button',
                class: 'lunara-desk-race' + (call ? '' : ' is-empty') + (changed(race) ? ' is-changed' : '') + (lost ? ' is-lost' : ''),
                'aria-expanded': String(open === race.slug),
                'data-race': race.slug,
                onclick: function () { openRace(race.slug); },
            },
            call ? (call.picture ? h('img', { src: call.picture.src, alt: '', loading: 'lazy', decoding: 'async' }) : poster(call)) : null,
            h('span', { class: 'lunara-desk-words' },
                h('small', {}, race.name),
                h('b', {}, call ? large(race, call) : 'Make a pick'),
                call && small(race, call) ? h('span', {}, small(race, call)) : null,
                lost ? h('em', { class: 'is-lost' }, 'Not nominated. Pick again.') : null,
                more > 0 ? h('em', {}, '+ ' + more + (more === 1 ? ' contender' : ' contenders')) : null
            ),
            changed(race) ? h('i', {}, 'Changed') : null);
        }));
        const picks = work.races.filter(function (race) { return race.calls.length; }).length;
        const out = work.races.filter(function (race) { return race.calls[0] && race.calls[0].nominated === false; }).length;
        root.querySelector('.lunara-desk-count').textContent = picks + ' of ' + work.races.length + ' races have a pick' + (out ? ', and ' + out + (out === 1 ? ' pick is' : ' picks are') + ' not nominated' : '') + '.';
    }

    /* ------------------------------------------------------------- One race ---- */

    function openRace(slug) {
        open = slug;
        adding = false;
        half = null;
        draw();
        const panel = root.querySelector('.lunara-desk-panel');
        panel.scrollTop = 0;
        panel.querySelector('h2').focus({ preventScroll: true });
    }

    function closeRace() {
        const was = open;
        open = '';
        draw();
        const row = root.querySelector('[data-race="' + was + '"]');
        if (row) row.focus();
    }

    /** A name becomes the pick. The one before it comes off the wall, or trades places with a contender. */
    function choose(race, name) {
        const have = race.calls.findIndex(function (call) { return same(call, name); });
        const kept = (race.off || []).findIndex(function (call) { return same(call, name); });
        const who = function (call) { if (race.of !== 'film' && name.person && !call.person) Object.assign(call, { person: name.person, nm: name.nm || '', pid: name.pid || 0 }); return call; };
        half = null;
        if (have === 0 && !adding) {
            who(race.calls[0]); // The pick had only its film until now.
            return draw();
        }
        let call;
        if (have >= 0) call = race.calls.splice(have, 1)[0];
        else if (kept >= 0) call = race.off.splice(kept, 1)[0];
        else call = { id: 0, film: name.film, tt: name.tt || '', person: name.person || '', nm: name.nm || '', tm: name.tm || 0, pid: name.pid || 0, poster: name.poster || '', sure: '', text: '', picture: name.picture || null, nominated: race.nominees ? true : null };
        who(call);
        if (adding) {
            call.sure = 'contender';
            race.calls.push(call);
            adding = false;
        } else {
            const before = race.calls.shift();
            if (before) {
                call.sure = call.id && have < 0 ? call.sure : before.sure;
                if (have > 0) {
                    before.sure = 'contender';
                    race.calls.unshift(before);
                } else race.off = [before].concat(race.off || []);
            }
            call.sure = call.sure || 'front_runner';
            race.calls.unshift(call);
        }
        draw();
    }

    /** A film without a person, in a race for people: first ask who it is. */
    function take(race, name) {
        if (race.of === 'film' || name.person) return choose(race, name);
        half = { name: name, people: null };
        draw();
        const mine = half;
        film(name, race.slug).then(function (found) { return found.people; }, function () { return []; }).then(function (people) {
            if (half !== mine) return;
            if (people.length === 1) return choose(race, Object.assign({}, name, people[0]));
            half.people = people;
            draw();
        });
    }

    function names(race) {
        const list = race.names.slice();
        race.calls.forEach(function (call) { if (!list.some(function (name) { return shown(race, name, call); })) list.unshift(call); });
        return h('div', { class: 'lunara-desk-names' }, list.map(function (name) {
            const place = race.calls.findIndex(function (call) { return shown(race, call, name); });
            return h('button', { type: 'button', 'aria-pressed': String(place === 0), class: place > 0 ? 'is-contender' : null, disabled: adding && place >= 0, 'data-at': large(race, name) + '|' + small(race, name), onclick: function () { choose(race, name); } },
                h('span', { class: 'lunara-desk-poster' }, poster(name), place === 0 ? h('i', {}, 'Your pick') : place > 0 ? h('i', {}, 'Contender') : null),
                h('b', {}, large(race, name)),
                small(race, name) ? h('span', {}, small(race, name)) : null);
        }));
    }

    function finder(race) {
        const found = h('div', { class: 'lunara-desk-found', role: 'status' });
        const look = function (event) {
            const words = event.target.value.trim(), mine = ++asked;
            window.clearTimeout(typing);
            if (words.length < 2) return found.replaceChildren();
            typing = window.setTimeout(function () {
                ask.find(words, race.slug).then(function (list) {
                    if (mine !== asked) return;
                    if (!list.length) return found.replaceChildren(h('p', {}, 'No film or person has this name. Check the spelling.'));
                    found.replaceChildren.apply(found, list.map(function (name) {
                        return h('button', { type: 'button', onclick: function () { take(race, name); } }, poster(name),
                            h('span', {}, h('b', {}, name.person || name.film), h('span', {}, name.person ? name.film : name.year || '')));
                    }));
                }, function () { found.replaceChildren(h('p', { class: 'is-fault' }, 'The film database does not answer now. Try again in a minute.')); });
            }, 250);
        };
        return h('div', { class: 'lunara-desk-find' },
            h('label', { for: 'lunara-desk-find' }, race.nominees ? 'Only a nominee can win this race.' : 'Somebody else?'),
            race.nominees ? null : h('input', { id: 'lunara-desk-find', type: 'search', placeholder: 'Type a film or a person', autocomplete: 'off', oninput: look }), found);
    }

    function who(race) {
        const name = half.name, song = race.of === 'song';
        const own = h('input', { id: 'lunara-desk-who', type: 'text', autocomplete: 'off' });
        const done = function (event) {
            event.preventDefault();
            if (own.value.trim()) choose(race, Object.assign({}, name, { person: own.value.trim() }));
        };
        return h('form', { class: 'lunara-desk-who', onsubmit: done },
            poster(name),
            h('div', {},
                h('h3', {}, song ? 'Which song of ' + name.film + '?' : 'Who, for ' + name.film + '?'),
                half.people === null ? h('p', {}, 'Looking…') : half.people.map(function (person) {
                    return h('button', { type: 'button', onclick: function () { choose(race, Object.assign({}, name, person)); } }, h('b', {}, person.person), person.role ? h('span', {}, person.role) : null);
                }),
                h('label', { for: 'lunara-desk-who' }, half.people && half.people.length ? 'Or type the name' : 'Type the name'),
                h('p', {}, own, h('button', { type: 'submit' }, 'Use it')),
                h('button', { type: 'button', class: 'is-quiet', onclick: function () { half = null; draw(); } }, 'Back')));
    }

    function details(race) {
        const call = race.calls[0], was = (at(race.slug, saved).calls[0]), off = (race.off || [])[0];
        if (!call) return null;
        const left = h('small', {});
        const count = function () { left.textContent = call.text.length > 180 ? 'The wall shows the first 180 letters. The page of the pick shows all.' : ''; };
        count();
        return h('div', { class: 'lunara-desk-details' },
            off && was && off.id === was.id ? h('p', { class: 'lunara-desk-off' }, large(race, off) + ' comes off your wall. The text is kept. ',
                h('button', { type: 'button', onclick: function () { race.off.shift(); off.sure = 'contender'; race.calls.push(off); draw(); } }, 'Keep as a contender')) : null,
            h('fieldset', {}, h('legend', {}, 'How sure are you?'), Object.keys(SURE).map(function (key) {
                return h('label', {}, h('input', { type: 'radio', name: 'lunara-desk-sure', checked: call.sure === key, 'data-at': key, onchange: function () { call.sure = key; drawRaces(); drawBar(); } }), h('span', {}, SURE[key]));
            })),
            h('div', { class: 'lunara-desk-why' }, h('label', { for: 'lunara-desk-why' }, 'Why? One or two sentences.'),
                call.long ? h('p', {}, 'This pick has a long text. ', h('a', { href: call.edit }, 'Open the full editor')) :
                    h('textarea', { id: 'lunara-desk-why', 'data-at': 'why', rows: 4, value: call.text, oninput: function (event) { call.text = event.target.value; count(); drawRaces(); drawBar(); } }), left),
            picture(race, call));
    }

    function picture(race, call) {
        const strip = h('div', { class: 'lunara-desk-stills' }), all = h('div', { class: 'lunara-desk-picture' });
        const look = function () {
            strip.replaceChildren(h('p', {}, 'Looking for pictures…'));
            film(call, race.slug).then(function (found) {
                const stills = found.stills;
                if (!stills.length) return strip.replaceChildren(h('p', {}, 'No other picture of this film yet.'));
                strip.replaceChildren.apply(strip, stills.map(function (still) {
                    return h('button', { type: 'button', 'aria-label': 'Use this picture', onclick: function () { call.picture = still; draw(); } }, h('img', { src: still.src, alt: '', loading: 'lazy' }));
                }));
            }, function () { strip.replaceChildren(h('p', { class: 'is-fault' }, 'The film database does not answer now. Try again in a minute.')); });
        };
        if (!call.id && !call.picture && !pictured.has(call)) { // A new pick gets a picture at once. The editor can change it.
            pictured.add(call);
            film(call, race.slug).then(function (found) {
                const one = found.people.find(function (person) { return plain(person.person) === plain(call.person); });
                if (one) call.pid = one.pid; // Its number at IMDb comes with the save.
                if (!found.stills.length || call.picture || busy) return;
                call.picture = found.stills[0];
                all.replaceWith(picture(race, call)); // Only this part: the editor can be in the middle of a sentence.
                drawRaces();
                drawBar();
            }, function () {});
        }
        all.append(h('h3', {}, 'Picture'));
        if (call.picture) all.append(h('img', { src: call.picture.src, alt: '' }));
        all.append(h('p', {}, h('button', { type: 'button', 'data-at': 'look', onclick: look }, 'Stills of the film'),
                window.wp && window.wp.media ? h('button', { type: 'button', onclick: function () { library(call); } }, 'My own picture') : null), strip);
        return all;
    }

    /** The media library of WordPress, for a photo of the person or a still of one's own. */
    function library(call) {
        const frame = window.wp.media({ title: 'Choose a picture', library: { type: 'image' }, multiple: false, button: { text: 'Use this picture' } });
        frame.on('select', function () {
            const one = frame.state().get('selection').first().toJSON(), sizes = one.sizes || {};
            call.picture = { id: one.id, src: (sizes.medium_large || sizes.large || sizes.full || one).url };
            draw();
        });
        frame.on('open', function () { frame.content.mode('browse'); }); // The library, and one tap beside it an upload.
        frame.open();
    }

    function contenders(race) {
        const rest = race.calls.slice(1);
        return h('div', { class: 'lunara-desk-more' }, h('h3', {}, 'Also on your wall'),
            rest.length ? h('ul', {}, rest.map(function (call, n) {
                return h('li', {}, poster(call), h('span', {}, h('b', {}, large(race, call)), small(race, call) ? h('span', {}, small(race, call)) : null),
                    h('button', { type: 'button', 'aria-label': 'Take ' + large(race, call) + ' off', onclick: function () { race.off = race.calls.splice(n + 1, 1).concat(race.off || []); draw(); } }, 'Take off'));
            })) : h('p', {}, 'Only your pick.'),
            h('button', { type: 'button', onclick: function () { adding = true; draw(); root.querySelector('.lunara-desk-panel').scrollTop = 0; } }, 'Add a contender'));
    }

    function drawPanel() {
        const panel = root.querySelector('.lunara-desk-panel'), race = open && at(open);
        const focus = panel.contains(document.activeElement) && document.activeElement.dataset.at;
        root.classList.toggle('is-open', Boolean(race));
        panel.hidden = !race;
        if (!race) return panel.replaceChildren();
        const inside = [
            h('header', {}, h('h2', { tabindex: '-1' }, race.name), h('button', { type: 'button', class: 'lunara-desk-done', onclick: closeRace }, 'Done')),
            h('p', { class: 'lunara-desk-hint' }, adding ? 'Tap a contender to add.' : race.nominees ? 'These are the nominees. Tap your winner.' : 'Tap your winner.'),
        ];
        if (half) inside.push(who(race));
        else inside.push(names(race), finder(race), adding ? h('button', { type: 'button', class: 'is-quiet', onclick: function () { adding = false; draw(); } }, 'Back') : [details(race), race.calls.length ? contenders(race) : null]);
        panel.replaceChildren.apply(panel, inside.flat(3).filter(Boolean));
        if (focus) Array.from(panel.querySelectorAll('[data-at]')).filter(function (one) { return one.dataset.at === focus; }).slice(0, 1).forEach(function (one) { one.focus({ preventScroll: true }); });
    }

    /* ----------------------------------------------------------------- Save ---- */

    function drawBar(word, fault) {
        const bar = root.querySelector('.lunara-desk-bar'), list = changes();
        root.querySelector('.lunara-desk-body').inert = Boolean(busy); // The answer of the site takes the place of the race, so nobody writes there now.
        bar.hidden = !list.length && !word;
        bar.classList.toggle('is-fault', Boolean(fault));
        bar.replaceChildren.apply(bar, [
            h('p', { role: 'status' }, word || (list.length === 1 ? '1 race changed' : list.length + ' races changed'),
                !word || fault ? h('span', {}, list.map(function (race) { return race.short; }).join(', ')) : null),
            list.length ? h('button', { type: 'button', class: 'is-quiet', disabled: Boolean(busy), onclick: undo }, 'Undo') : null,
            list.length ? h('button', { type: 'button', class: 'is-main', disabled: Boolean(busy), onclick: save }, busy || 'Save') : h('a', { href: desk.wall }, 'See the wall'),
        ].filter(Boolean));
    }

    function undo() {
        work = copy(saved);
        adding = false;
        half = null;
        draw();
    }

    /** One race after the other: a new picture takes the site some seconds. A fault in one race does not stop the others. */
    function save() {
        const list = changes(), notes = [], faults = [];
        let silent = false;
        list.reduce(function (before, race, n) {
            return before.then(function () {
                if (silent) return null;
                busy = list.length === 1 ? 'Saving…' : 'Saving ' + (n + 1) + ' of ' + list.length + '…';
                drawBar();
                return ask.save({ race: race.slug, stamp: race.stamp, calls: race.calls }).then(function (answer) {
                    [saved, work].forEach(function (state) { state.races[state.races.findIndex(function (one) { return one.slug === race.slug; })] = copy(answer.race); });
                    if (answer.word) notes.push(answer.word);
                }, function (error) {
                    silent = !(error && error.data && error.data.status); // Without an answer for this race, the next one gets none too.
                    faults.push(!silent && error.message || 'The site did not answer. Try again.');
                });
            });
        }, Promise.resolve()).then(function () {
            const left = changes().length, done = list.length - left;
            busy = '';
            draw();
            drawBar((done ? [(done === 1 ? '1 race is' : done + ' races are') + ' saved. Your readers see it in about 1 minute.'] : []).concat(notes, faults).join(' '), notes.length || faults.length);
            if (document.activeElement === document.body) root.querySelector('.lunara-desk-bar a, .lunara-desk-bar .is-main').focus({ preventScroll: true }); // The button that had the focus is gone.
        });
    }

    function draw() {
        drawRaces();
        drawPanel();
        drawBar();
    }

    window.addEventListener('beforeunload', function (event) { if (changes().length) event.preventDefault(); });
    document.addEventListener('keydown', function (event) { if (event.key === 'Escape' && open && !document.querySelector('body.modal-open')) closeRace(); }); // The media library closes itself.
    draw();
}());
