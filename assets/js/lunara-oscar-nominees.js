/*
 * The nominees, one time for the whole site: the second part of the Oscar Desk (see inc/oscar-desk.php).
 *
 * The editor pastes the list of the Academy. The Oscars plugin reads it, finds the film and the
 * person behind each name, and says which ones it is not sure about. One button then puts the list
 * into the ledger, and the ballot, the picks and Oscar night read it there.
 *
 * Long work goes in steps, and each step is saved on the site. So the editor can close the page and
 * come back, and no step is too long for the server.
 */
(function () {
    'use strict';

    const root = document.querySelector('.lunara-desk-nominees');
    const desk = window.LunaraOscarNominees;
    if (!root || !desk) return;

    let state = desk.state, word = '', fault = false, busy = false, again = null, leaving = false;

    /** An element, as in lunara-oscar-desk.js. */
    function h(tag, props) {
        const node = document.createElement(tag);
        Object.entries(props || {}).forEach(function (entry) {
            const name = entry[0], value = entry[1];
            if (value === null || value === undefined || value === false) return;
            if (name.slice(0, 2) === 'on') node.addEventListener(name.slice(2), value);
            else node.setAttribute(name, value === true ? '' : value);
        });
        Array.prototype.slice.call(arguments, 2).flat(3).forEach(function (child) {
            if (child !== null && child !== undefined && child !== false && child !== '') node.append(child);
        });
        return node;
    }
    const button = function (words, act, kind) { return h('button', { type: 'button', class: kind || null, disabled: busy, onclick: act }, words); };
    const many = function (count, one, more) { return count + ' ' + (count === 1 ? one : more); };

    /* ------------------------------------------------------------- The steps ---- */

    /** Ask the plugin. Its answer is always the whole state. */
    function send(what, data) {
        return window.wp.apiFetch({ path: desk.path + '/' + what, method: 'POST', data: data || {} }).then(function (answer) { state = answer; });
    }

    /** Look up name after name, until none is left. */
    function look() {
        if (!state.list || !state.list.left) return Promise.resolve();
        say('Looking up each film and person. ' + many(state.list.left, 'name', 'names') + ' left…');
        const before = state.list.left;
        return send('look').then(function () {
            if (state.list && state.list.left >= before) throw new Error('The film database gave no answer. Nothing is lost. Try again in a minute.');
            return look();
        });
    }

    /** The import of the plugin: a second table, part after part, and then the two change in one step. */
    function write(doing, offset, tries) {
        const form = new FormData();
        Object.entries({ action: desk.import.action, nonce: state.import || desk.import.nonce, offset: offset }).forEach(function (one) { form.append(one[0], one[1]); });
        return fetch(desk.import.url, { method: 'POST', body: form, credentials: 'same-origin' }).then(function (answer) { return answer.json(); }).then(function (answer) {
            if (!answer.success) throw Object.assign(new Error((answer.data && answer.data.message || answer.data || 'The site did not take the list.') + ' Your readers still see the old pages.'), { final: true });
            if (answer.data.done) return null;
            say(doing + Math.floor(100 * answer.data.offset / answer.data.total_rows) + '%. Keep this page open.');
            return write(doing, answer.data.offset, 0);
        }, function () { return Promise.reject(new Error('The site did not answer.')); }).catch(function (error) {
            if (error.final || tries > 2) throw error;
            return new Promise(function (go) { setTimeout(go, 1500 * (tries + 1)); }).then(function () { return write(doing, offset, tries + 1); });
        });
    }

    /** The published list goes into the database, or comes out of it. Until the import is complete, the readers keep what they have. */
    function change(what, doing) {
        leaving = false;
        work(doing + '0%. Keep this page open.', function () {
            return send(what).then(function () { return write(doing, 0, 0); }).then(function () { return window.wp.apiFetch({ path: desk.path }); }).then(function (answer) { state = answer; });
        });
    }
    const publish = function () { change('publish', 'Writing the nominees into the Oscars database: '); };

    function say(words) {
        word = words;
        draw();
    }

    function work(words, steps) {
        busy = true;
        fault = false;
        again = null;
        say(words);
        steps().then(function () {
            busy = false;
            say('');
        }, function (error) {
            busy = false;
            fault = true;
            again = function () { work(words, steps); };
            say(error && error.message || 'The site did not answer. Try again.');
        });
    }

    /* ------------------------------------------------------------ The screen ---- */

    function paste() {
        const text = h('textarea', { id: 'lunara-desk-list', rows: 10, placeholder: 'Performance by an actor in a leading role\n…', disabled: busy });
        const read = function (event) {
            event.preventDefault();
            const words = text.value;
            if (words.trim()) work('Reading the list…', function () { return send('read', { text: words }).then(look); });
        };
        return h('form', { onsubmit: read },
            h('h2', {}, 'Paste the list one time'),
            h('p', {}, 'The Academy names the nominees on ' + desk.named + '. Copy the whole list with its headings, and paste it here. The screen sorts it into the races, and finds each film and person.'),
            h('label', { for: 'lunara-desk-list' }, 'The list of the Academy'), text,
            h('p', {}, h('button', { type: 'submit', class: 'is-main', disabled: busy }, 'Read the list')),
            state.live ? h('p', { class: 'lunara-desk-places' }, 'The list from before stays live until you publish another one.') : null, off());
    }

    /** The way back. It asks one time, because it changes what the readers see. */
    function off() {
        if (!state.live) return null;
        const ask = function (on) { return function () { leaving = on; draw(); }; };
        if (!leaving) return h('p', {}, button('Take the nominees off the site', ask(true), 'is-quiet'));
        return h('p', { class: 'lunara-desk-off' }, 'The Oscars database, the ballot and your picks then have the names from before the nominations. Your list stays on this screen.',
            button('Yes, take them off', function () { change('withdraw', 'Taking the nominees out of the Oscars database: '); }), button('Keep them', ask(false), 'is-quiet'));
    }

    /** The address of a film or a person, for a name that the film database does not settle. */
    function address(one) {
        const own = h('input', { type: 'text', 'aria-label': 'IMDb address of ' + one.name, placeholder: 'https://www.imdb.com/' + (one.what_is === 'film' ? 'title' : 'name') + '/…', disabled: busy });
        return h('p', { class: 'lunara-desk-own' }, own, button('Use this address', function () { if (own.value.trim()) fix(one, own.value.trim()); }));
    }

    function fix(one, id) {
        work('Saving…', function () { return send('fix', { what_is: one.what_is, film: one.film, name: one.name, id: id }).then(look); });
    }

    /** One name that is not sure. */
    function doubt(one) {
        return h('li', {},
            h('p', {}, h('b', {}, one.name), ' ', h('span', {}, (one.what_is === 'film' ? 'Which film is this? ' : 'Who is this? ') + one.place)),
            one.options.length ? h('div', {}, one.options.map(function (option) {
                return h('button', { type: 'button', disabled: busy, onclick: function () { fix(one, option.id); } }, option.picture ? h('img', { src: option.picture, alt: '' }) : null, h('span', {}, h('b', {}, option.name), h('span', {}, option.known)));
            }), button('None of these', function () { fix(one, ''); }, 'is-quiet')) : null,
            address(one));
    }

    /** The film and the people behind one nomination, and a way to give another answer. */
    function answers(race, row, n) {
        return row.known && row.known.length ? h('details', { class: 'lunara-desk-change', 'data-at': race.slug + ' ' + n }, h('summary', {}, 'Check or change'), row.known.map(function (one) {
            return h('div', {}, h('p', {}, h('b', {}, one.name), ' ', one.id ? h('a', { href: 'https://www.imdb.com/' + (one.what_is === 'film' ? 'title' : 'name') + '/' + one.id + '/', target: '_blank', rel: 'noopener' }, 'Look at IMDb') : h('span', {}, 'No page at IMDb')),
                address(one), one.id ? button('Remove this IMDb page', function () { fix(one, ''); }, 'is-quiet') : null);
        })) : null;
    }

    /** Each open question one time, also when a film stands in many races. */
    function doubts() {
        const seen = new Map();
        state.list.races.forEach(function (race) {
            race.rows.forEach(function (row) {
                row.open.forEach(function (one) {
                    const key = one.what_is + '|' + one.film + '|' + one.name;
                    if (!seen.has(key)) seen.set(key, Object.assign({ place: race.name + (one.what_is === 'film' ? '' : ', ' + one.film) }, one));
                });
            });
        });
        return Array.from(seen.values());
    }

    function check() {
        const list = state.list, all = doubts(), rows = list.races.reduce(function (sum, race) { return sum + race.rows.length; }, 0), done = list.live && !list.changed;
        // A person without an answer is no question: the name stands on the site as plain text. A film without one has no page and no poster.
        const plain = all.filter(function (one) { return one.what_is !== 'film' && !one.options.length; }), open = all.filter(function (one) { return !plain.includes(one); });
        return [
            h('h2', {}, done ? 'The nominees are live' : list.live ? 'Publish your corrections' : 'Check the list'),
            h('p', {}, many(list.races.length, 'race', 'races') + ', ' + many(rows, 'nomination', 'nominations') + '. ' + (list.left ? many(list.left, 'name is', 'names are') + ' not looked up yet.' : open.length ? many(open.length, 'name needs', 'names need') + ' your eye.' : 'No name needs your eye.')),
            list.missing.length ? h('p', { class: 'is-fault' }, 'Not in the list: ' + list.missing.join(', ') + '.') : null,
            list.left && !busy ? h('p', {}, button('Look up the other names', function () { work('Looking up each film and person…', look); }, 'is-main')) : null,
            open.length ? h('ul', { class: 'lunara-desk-doubts' }, open.map(doubt)) : null,
            h('div', { class: 'lunara-desk-go' },
                done ? h('p', {}, h('a', { class: 'is-main', href: desk.picks }, 'See which of your picks are nominated')) : list.left ? null : h('p', {}, button(list.live ? 'Publish the corrections' : 'Publish the nominees', publish, 'is-main')),
                done ? null : h('p', { class: 'lunara-desk-places' }, 'One tap puts them into the Oscars database, the ballot of your readers, and the races on “My picks”. Posters and portraits come after that by themselves.' + (open.length ? ' You can publish now and answer the open names later.' : ''))),
            h('div', { class: 'lunara-desk-lists' }, list.races.map(function (race) {
                const bare = race.rows.some(function (row) { return !row.line; }), fits = race.rows.length === race.count;
                return h('details', { open: !fits || bare, 'data-at': race.slug }, h('summary', {}, h('span', {}, race.name), h('b', { class: fits ? null : 'is-fault' }, fits ? String(race.count) : race.rows.length + ' of ' + race.count)),
                    h('ol', {}, race.rows.map(function (row, n) {
                        return h('li', {}, row.poster ? h('img', { src: row.poster, alt: '', loading: 'lazy' }) : null, h('div', {}, h('b', {}, row.title), row.line ? h('span', {}, row.line) : h('span', { class: 'is-fault' }, 'The text has no name for this nomination.'), answers(race, row, n)));
                    })));
            }), plain.length && !list.left ? h('details', { class: 'lunara-desk-plain', 'data-at': 'plain' }, h('summary', {}, h('span', {}, 'Names without a page of their own'), h('b', {}, String(plain.length))),
                h('p', { class: 'lunara-desk-places' }, 'The film database does not know these people. Their names stand on the site as plain text, so there is nothing that you must do. Do you know the IMDb address of one? Then paste it here.'),
                h('ul', { class: 'lunara-desk-doubts' }, plain.map(function (one) { return h('li', {}, h('p', {}, h('b', {}, one.name), ' ', h('span', {}, one.place)), address(one)); }))) : null),
            h('p', {}, button('Paste another list', function () { work('One moment…', function () { return send('drop'); }); }, 'is-quiet')), off(),
        ];
    }

    function draw() {
        const text = root.querySelector('textarea'), kept = text ? text.value : '', opened = new Map(Array.from(root.querySelectorAll('details')).map(function (one) { return [one.dataset.at, one.open]; }));
        root.replaceChildren.apply(root, [word ? h('p', { class: 'lunara-desk-word' + (fault ? ' is-fault' : ''), role: 'status' }, word, again ? ' ' : null, again ? button('Try again', again) : null) : null, state.list ? check() : paste()].flat().filter(Boolean));
        if (kept && root.querySelector('textarea')) root.querySelector('textarea').value = kept;
        root.querySelectorAll('details').forEach(function (one) { if (opened.has(one.dataset.at)) one.open = opened.get(one.dataset.at); });
    }

    window.addEventListener('beforeunload', function (event) { if (busy) event.preventDefault(); });
    draw();
    if (state.list && state.list.left) work('Looking up each film and person…', look); // The page was closed in the middle of it.
}());
