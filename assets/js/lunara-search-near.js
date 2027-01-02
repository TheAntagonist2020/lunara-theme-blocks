/*
 * The search. Where the site finds nothing, the film, the director or the year with the nearest name comes on one
 * large still, or as strips where there are more films. Each letter in the field looks again. Enter asks the site.
 */
(function () {
    'use strict';

    const F = window.LunaraFrames;
    if (!F || !F.Strips) return;
    const { make } = F;

    const SMALL = new Set(['the', 'a', 'an', 'of', 'and', 'in', 'to', 'for', 'on', 'at']);
    const plain = text => text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/&/g, ' and ').replace(/['’.]/g, '').replace(/[^a-z0-9]+/g, ' ').trim();
    const strong = text => { const all = text.split(' '), some = all.filter(word => !SMALL.has(word)); return some.length ? some : all; };

    /** How many letters are wrong: put in, left out, changed, or turned around. */
    const wrong = (a, b) => {
        let before = [], last = Array.from({ length: b.length + 1 }, (_, n) => n);
        for (let i = 1; i <= a.length; i++) {
            const now = [i];
            for (let j = 1; j <= b.length; j++) {
                now[j] = Math.min(last[j] + 1, now[j - 1] + 1, last[j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1));
                if (i > 1 && j > 1 && a[i - 1] === b[j - 2] && a[i - 2] === b[j - 1]) now[j] = Math.min(now[j], before[j - 2] + 1);
            }
            before = last;
            last = now;
        }
        return last[b.length];
    };
    /** How much a word is like another one, from 0 to 1. */
    const like = (word, other) => {
        if (word === other) return 1;
        if (word.length < 4 || other.length < 3) return 0;
        const start = word[0] === other[0] || (word[0] === other[1] && word[1] === other[0]) ? 1 : .85; // The first letter is seldom wrong.
        const all = 1 - wrong(word, other) / Math.max(word.length, other.length), half = 1 - wrong(word, other.slice(0, word.length)) / word.length; // Or it is not complete yet.
        return start * (other.length > word.length + 1 ? Math.max(all, half * .94) : all);
    };
    /** How near a name is to the words of the reader, from 0 to 1. Each longer word needs a partner in the name. */
    const near = (words, name) => {
        const parts = name.parts || (name.parts = strong(name.plain)), size = words.reduce((sum, word) => sum + word.length, 0), met = new Set();
        let sum = 0, own = 0, weak = false;
        words.forEach(word => {
            let best = 0, at = -1;
            parts.forEach((part, n) => { const score = like(word, part); if (score > best) { best = score; at = n; } });
            const by = Math.max(0, ...name.more.map(part => like(word, part)));
            if (by > best) { best = by; at = -1; } else if (best > .6) own += word.length;
            if (word.length > 3 && best < .55) weak = true;
            sum += best * word.length;
            if (at >= 0 && best > .6) met.add(at);
        });
        const share = Array.from(met).reduce((all, n) => all + parts[n].length, 0) / parts.join('').length;
        return Math.max(weak || !own ? 0 : sum / size * (.9 + .1 * share), like(words.join(''), parts.join('')));
    };

    class Search {
        /**
         * @param {Object[]} others Films without a review that had an Oscar nomination.
         * @param {string}   own    The words that the site has answered on this page.
         */
        constructor(page, others, own, context) {
            const people = new Map(), last = by => by.split(' and ').map(name => plain(name).split(' ').pop());
            F.films.forEach(film => { if (film.by) people.set(film.by, [...(people.get(film.by) || []), film]); });
            this.titles = [...F.films, ...others].map(film => { const name = plain(film.film); return { plain: name, joined: name.replace(/ /g, ''), more: film.by ? last(film.by) : [], film }; });
            this.people = Array.from(people, ([by, films]) => {
                const family = last(by), pair = family.length > 1 && family[0] === family[1];
                return { plain: plain(by) + (pair ? ' ' + family[0] + ' brothers' : ''), parts: pair ? [family[0]] : family, more: plain(by).split(' ').filter(word => !family.includes(word) && word !== 'and').concat(pair ? ['brothers', 'sisters'] : []), name: F.names(by), films };
            });
            this.best = F.films.filter(film => film.score === 5).sort(() => Math.random() - .5);
            this.turn = 0;
            const view = new F.View(page, context), open = (film, from, list) => view.open(film, from, list || this.strips.films), stage = this.stage = F.find(page, 'ask-stage');
            this.own = own;
            this.list = F.find(page, 'ask-found');
            this.say = F.find(page, 'ask-say');
            this.first = this.say.textContent;
            this.one = stage.appendChild(make('div', 'ask-one'));
            const picture = this.one.appendChild(make('div', 'scene'));
            this.words = this.one.appendChild(make('div', 'ask-words'));
            this.scene = new F.Scene(picture, () => '(min-width: 1000px) 66vw, 100vw', entry => this.tell(entry.film));
            this.many = stage.appendChild(make('div', 'ask-many'));
            this.name = this.many.appendChild(make('h2', 'ask-name'));
            const strips = this.many.appendChild(make('div', 'strips is-ready')), cap = this.many.appendChild(make('div', 'cap-box'));
            this.strips = new F.Strips(strips, film => F.caption(cap, film, open), open, context);
            this.strips.play(!F.quiet.matches);
            this.also = make('h2', 'ask-also');
            const wall = make('div', 'wall');
            stage.after(this.also, wall);
            this.wall = new F.Wall(page, wall, (film, from, list) => view.open(film, from, list), context);
        }

        /** What the words find among the films. */
        find(text) {
            const asked = plain(text), joined = asked.replace(/ /g, ''), inside = name => (' ' + name).includes(' ' + asked), has = one => inside(one.plain) || (joined.length > 4 && one.joined.startsWith(joined));
            if (asked.length < 2) return { kind: 'none', text };
            if (/^(?:19|20)\d\d$/.test(asked)) { // A year, or the nearest one with films
                const year = Array.from(new Set(F.films.map(film => film.year))).sort((a, b) => Math.abs(a - asked) - Math.abs(b - asked) || a - b)[0];
                return { kind: year === Number(asked) ? 'found' : 'mean', text, year, films: F.colors.filter(film => film.year === year) };
            }
            const people = this.people.filter(one => inside(one.plain)), films = new Set([...this.titles.filter(one => one.film.id && has(one)).map(one => one.film), ...people.flatMap(one => one.films)]);
            if (!films.size) F.films.filter(film => inside(plain(film.take))).forEach(film => films.add(film));
            if (films.size) return { kind: 'found', text, films: F.colors.filter(film => films.has(film)), name: people.length === 1 && people[0].films.length === films.size ? people[0].name : '' };
            const other = this.titles.find(one => !one.film.id && has(one));
            if (other) return { kind: 'other', text, film: other.film };
            const words = strong(asked), marks = [...this.titles.map(one => ({ film: one.film, score: near(words, one) })), ...this.people.map(one => ({ person: one, score: near(words, one) - .02 }))].sort((a, b) => b.score - a.score), [first] = marks;
            if (!first || first.score < .64) return { kind: 'lost', text };
            if (first.person) {
                const { name, films: all } = first.person;
                return all.length > 1 ? { kind: 'mean', text, name, films: F.colors.filter(film => all.includes(film)) } : { kind: 'typo', text, name, film: all[0] };
            }
            const same = marks.filter(one => one.film && one.film.id && one.score > first.score - .035).map(one => one.film);
            return same.length > 1 && same.includes(first.film) ? { kind: 'mean', text, films: F.colors.filter(film => same.includes(film)) } : { kind: 'typo', text, film: first.film };
        }

        ask(text) {
            const asked = plain(text), answer = Boolean(this.list) && asked === this.own;
            if (this.asked === asked) return;
            this.asked = asked;
            this.stage.hidden = answer;
            if (this.list) this.list.hidden = !answer;
            if (!answer) { this.show(this.find(text.trim())); return; }
            this.say.textContent = this.first;
            this.more(null);
        }

        luck() { return this.best[this.turn++ % this.best.length]; }

        show(found) {
            const { kind, text, name, year } = found, reviews = n => F.count(n, 'review', 'reviews');
            this.found = found;
            if (found.films && found.films.length === 1) { [found.film] = found.films; found.films = null; }
            this.say.textContent = kind === 'none' ? reviews(F.films.length) : kind === 'found' ? reviews(found.films ? found.films.length : 1) + ' for “' + text + '”' : (this.asked === this.own ? 'Nothing' : 'No review') + ' for “' + text + '”.';
            if (kind === 'lost' || kind === 'none') found.film = this.luck();
            this.one.hidden = Boolean(found.films);
            this.many.hidden = !found.films;
            if (!found.films) {
                this.scene.set([F.entry(found.film)], 0, this.scene.shown && this.scene.at >= 0 ? 'curtain' : 'cut');
                return;
            }
            this.scene.at = -1;
            this.name.textContent = kind === 'found' ? name || (year ? String(year) : '') : year ? 'The nearest year is ' + year : 'Did you mean ' + (name || 'one of these') + '?';
            this.name.hidden = !this.name.textContent;
            this.strips.show(found.films, this.strips.films.length ? 1 : 0);
            this.more(null);
        }

        /** The words beside the one film. */
        tell(film) {
            const { kind, name } = this.found, title = make('h2', film.film.length > 24 ? 'is-long' : ''), foot = make('p', 'ask-foot'), parts = [title];
            const small = { typo: 'Did you mean' + (name ? ' ' + name + '?' : ''), lost: 'A five-star film instead', none: 'A five-star film' }[kind];
            F.paint(this.one, film);
            F.say(title, [[film.film, true]]);
            if (small) parts.unshift(make('p', 'ask-mean', small));
            if (film.id) {
                parts.push(make('p', 'ask-take', film.take), F.stars(film.score));
                foot.append(F.link('Read the review', film.url, 'button'));
            } else {
                const note = make('p', 'ask-note', 'No review yet. ');
                note.append(make('span', '', F.count(film.noms, 'Oscar nomination', 'Oscar nominations') + (film.wins ? ', ' + F.count(film.wins, 'win', 'wins') : '') + '.'));
                parts.push(make('p', 'ask-take', String(film.year)), note);
                foot.append(F.link('See its Oscar page', '/oscars/title/' + film.tt + '/', 'button'));
            }
            if (kind === 'lost' || kind === 'none') {
                const next = foot.appendChild(make('button', 'button', 'Another film'));
                next.type = 'button';
                next.addEventListener('click', () => this.scene.set([F.entry(this.luck())], 0, 'curtain'));
            }
            this.words.replaceChildren(...parts, foot);
            F.fit(title, .6);
            this.more(film);
        }

        /** Below it, more films of the same director, or in the same colors. */
        more(film) {
            const own = film && film.by ? F.films.filter(one => one.by === film.by && one !== film) : [];
            let films = own, title = film && film.by ? 'More by ' + F.names(film.by) : '';
            if (film && own.length < 2) {
                const key = F.lab(film.k), away = one => { const c = F.lab(one.k); return Math.hypot((c[0] - key[0]) * .8, (c[1] - key[1]) * 1.8, (c[2] - key[2]) * 1.8); };
                films = F.films.filter(one => one !== film).sort((a, b) => away(a) - away(b)).slice(0, 6);
                title = 'In the same colors';
            }
            this.also.textContent = title;
            this.also.hidden = !title;
            this.wall.box.hidden = !films.length;
            if (films.length) this.wall.show([{ name: '', films: films.slice(0, 12), size: 3 }], true);
        }
    }

    /** The field, and the button that empties it. `act` gets the words some time after each letter. */
    const listen = (page, act, context) => {
        const form = F.find(page, 'ask'), field = form.querySelector('input'), clear = F.button('close', 'Empty the field', 'ask-clear');
        let wait = 0;
        const look = () => {
            field.defaultValue = field.value; // The way back of an iPhone keeps only this one.
            clear.hidden = !field.value;
            window.clearTimeout(wait);
            wait = window.setTimeout(() => act(field.value), 260);
        };
        clear.hidden = !field.value;
        clear.addEventListener('click', () => { field.value = ''; look(); field.focus(); });
        field.after(clear);
        field.addEventListener('input', look);
        field.addEventListener('focus', () => { // An iPhone would move the field behind the header.
            if (F.touch.matches) window.scrollTo({ top: window.scrollY + form.getBoundingClientRect().top - parseFloat(window.getComputedStyle(form).scrollMarginTop), behavior: 'instant' });
        });
        context.cleanup(() => window.clearTimeout(wait));
        return field;
    };

    window.LunaraApp.register('frames-search', (root, context) => {
        const page = root.querySelector('[data-lunara-frames="search"]');
        if (!page) return null;
        const own = plain(page.dataset.words || '');
        let search = null, starts = false;
        const start = async () => {
            if (starts) return;
            starts = true;
            const [others] = await Promise.all([page.dataset.others ? F.list(page.dataset.others).catch(() => []) : [], F.load(page)]);
            if (context.signal.aborted || !F.films.length) return;
            F.onfine = null;
            search = new Search(page, others, own, context);
            search.ask(field.value);
            page.classList.add('is-ready');
        };
        const later = () => start().catch(() => { starts = false; }), act = text => { if (search) search.ask(text); else if (plain(text) !== own) later(); }, field = listen(page, act, context);
        if (!F.find(page, 'ask-found')) return start();
        // The page has its answer already, so the list of all films waits for the reader. The way back can bring other words into the field.
        page.classList.add('is-ready');
        field.addEventListener('focus', later);
        context.on(window, 'pageshow', () => act(field.value));
        return null;
    });
})();
