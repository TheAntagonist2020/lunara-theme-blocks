/*
 * The wall of film stills: no gap between them, and a better film has a larger still. Only the stills near the
 * screen are on the page. The line at the side holds the colors of the whole wall and leads to any place of it.
 * A tap on a still opens the film over the page, and a finger goes on to the next one.
 */
(function () {
    'use strict';

    const F = window.LunaraFrames;
    if (!F || F.Wall) return;
    const { make, clamp } = F;
    const root = document.documentElement;
    const OPEN = 'lunara-frames-is-open';
    F.isOpen = () => root.classList.contains(OPEN);

    /* ---- The large view of a film ---- */

    F.View = class {
        constructor(page, context) {
            const box = this.box = page.appendChild(make('dialog', 'view'));
            box.tabIndex = -1;
            box.setAttribute('aria-label', 'One film');
            this.picture = box.appendChild(make('div', 'scene'));
            this.line = box.appendChild(make('div', 'cells'));
            this.words = box.appendChild(make('div', 'view-words'));
            const bar = box.appendChild(make('div', 'view-bar')), steps = [['back', 'The film before'], ['on', 'The next film'], ['close', 'Close']].map(([name, label]) => {
                const button = bar.appendChild(F.button(name, label));
                button.addEventListener('click', () => this[name]());
                return button;
            });
            this.count = make('span', 'view-count');
            bar.insertBefore(this.count, steps[2]);
            this.scene = new F.Scene(this.picture, () => '(min-width: 1000px) max(63vw, 160vh), 100vw', (entry, how) => this.tell(entry.film, how));
            this.scene.follow(box);
            this.cells = new F.Cells(this.line, 'Move through the films', (n, rests) => this.scene.go(n, rests ? 'cut' : 'peek'), context);
            box.addEventListener('cancel', event => { event.preventDefault(); this.close(); });
            box.addEventListener('keydown', event => {
                if (event.key === 'ArrowRight') this.on(); else if (event.key === 'ArrowLeft') this.back(); else return;
                event.preventDefault();
            });
            // The way back of the browser closes the film, and stays on the page.
            context.on(window, 'popstate', event => { if (this.is && !(event.state && event.state.lunaraFilm)) this.leave(); });
            context.cleanup(() => { if (this.is) this.end(); });
        }

        back() { this.scene.go(this.scene.at - 1); }

        on() { this.scene.go(this.scene.at + 1); }

        tell(film, how) {
            const { at, list } = this.scene, now = how === 'peek', title = make('h2', film.film.length > 26 ? 'is-long' : ''), head = make('div', 'view-head'), line = make('p', 'view-line');
            this.words.style.transition = how === 'cut' ? 'none' : ''; // The first film has its color at once.
            F.paint(this.box, film);
            F.say(title, [[film.film, true]], now);
            head.append(F.stars(film.score), title);
            if (film.take) head.append(make('p', 'view-take', film.take));
            head.append(make('p', 'view-facts', film.year + (film.by ? ', directed by ' + F.names(film.by) : '')));
            if (film.line) F.say(line, [[film.line, true]], now);
            this.words.replaceChildren(head, ...(film.line ? [line] : []), F.link('Read the review', film.url, 'button'));
            F.fit(title, .6);
            this.words.scrollTop = 0;
            this.count.textContent = (at + 1) + ' of ' + list.length;
            this.cells.go(at, film.film, now ? 160 : 420);
            this.film = film;
            window.clearTimeout(this.note);
            this.note = window.setTimeout(() => { if (this.is && !this.leaves) window.history.replaceState({ ...window.history.state, lunaraFilm: film.id }, ''); }, 400);
        }

        /**
         * @param {Object}           film Film.
         * @param {Element|Object}   from Its still on the page, or where that is. The picture grows out of it.
         * @param {Object[]}         list The films before and after it.
         * @param {boolean}          back Whether the reader comes back to the open film.
         */
        open(film, from, list, back = false) {
            const rect = from && (from.getBoundingClientRect ? from.getBoundingClientRect() : from);
            this.from = document.activeElement;
            this.is = true;
            this.leaves = false;
            root.classList.add(OPEN);
            this.box.showModal();
            this.box.focus({ preventScroll: true });
            if (!back) window.history.pushState({ ...window.history.state, lunaraFilm: film.id }, '');
            this.cells.set(list);
            this.cells.at = list.indexOf(film);
            this.scene.shown = null;
            this.scene.set(list.map(F.entry), list.indexOf(film));
            if (!rect || !rect.width || F.quiet.matches) return;
            const to = this.picture.getBoundingClientRect(), grow = 'translate(' + (rect.left - to.left) + 'px,' + (rect.top - to.top) + 'px) scale(' + rect.width / to.width + ',' + rect.height / to.height + ')';
            const soft = (part, frames, ms, delay = 0) => F.glide(part, frames, ms, delay).then(() => F.release(part));
            soft(this.picture, [{ transform: grow, transformOrigin: '0 0' }, { transform: 'none', transformOrigin: '0 0' }], 460); // Out of the place of the tap
            [this.words, this.line].forEach(part => soft(part, [{ opacity: .01 }, { opacity: 1 }], 380, 160));
            soft(this.box, [{ backgroundColor: 'rgba(5,11,18,0)' }, { backgroundColor: 'rgba(5,11,18,1)' }], 300);
        }

        /** The reader closes it: the way back does the rest, so that it does not open again later. */
        close() {
            if (!this.is || this.leaves) return;
            if (window.history.state && window.history.state.lunaraFilm) window.history.back(); else this.leave();
        }

        leave() {
            if (!this.is || this.leaves) return;
            this.leaves = true;
            if (F.quiet.matches) { this.end(); return; }
            F.glide(this.box, [{ opacity: 1, transform: 'none' }, { opacity: .01, transform: 'scale(.97)' }], 220, 0, 'ease-in').then(() => this.end());
        }

        end() {
            this.is = false;
            this.box.close();
            root.classList.remove(OPEN);
            F.release(this.box);
            if (this.from && this.from.isConnected) this.from.focus({ preventScroll: true });
        }
    };

    /* ---- The plan of the wall ---- */

    // A band is one row over the full width: fields of 16:9 as [from the left, from the top, width]. The width has 12 parts, or 6 on a phone.
    const BANDS = {
        wide: {
            one: [[0, 0, 12]], two: [[0, 0, 6], [6, 0, 6]], three: [[0, 0, 4], [4, 0, 4], [8, 0, 4]], four: [[0, 0, 3], [3, 0, 3], [6, 0, 3], [9, 0, 3]],
            left: [[0, 0, 8], [8, 0, 4], [8, 4, 4]], right: [[0, 0, 4], [0, 4, 4], [4, 0, 8]],
            lead: [[0, 0, 6], [6, 0, 3], [9, 0, 3], [6, 3, 3], [9, 3, 3]], tail: [[0, 0, 3], [3, 0, 3], [0, 3, 3], [3, 3, 3], [6, 0, 6]], six: [0, 2, 4, 6, 8, 10].map(x => [x, 0, 2])
        },
        slim: { one: [[0, 0, 6]], two: [[0, 0, 3], [3, 0, 3]], three: [[0, 0, 2], [2, 0, 2], [4, 0, 2]], left: [[0, 0, 4], [4, 0, 2], [4, 2, 2]], right: [[0, 0, 2], [0, 2, 2], [2, 0, 4]] }
    };
    // For each size of a chapter: the bands in their order, and those that can close it.
    const ORDER = {
        wide: { 4: ['left', 'three', 'right', 'two'], 3: ['lead', 'three', 'tail', 'four'], 2: ['four', 'four', 'three'], 1: ['six', 'six', 'four'] },
        slim: { 4: ['one', 'left', 'two', 'right'], 3: ['left', 'two', 'right', 'three'], 2: ['two', 'three'], 1: ['three', 'two'] }
    };
    const CLOSE = {
        wide: { 4: ['left', 'three', 'two', 'right'], 3: ['three', 'four', 'lead', 'two'], 2: ['four', 'three', 'two'], 1: ['six', 'four', 'three', 'two'] },
        slim: { 4: ['left', 'two', 'one', 'right'], 3: ['two', 'left', 'three'], 2: ['two', 'three'], 1: ['three', 'two'] }
    };
    const TWICE = ['three', 'four', 'six']; // These can follow themselves.

    /** The names of bands whose fields are exactly `count`. */
    const bands = (count, kind, size) => {
        const set = BANDS[kind], order = ORDER[kind][size], all = [];
        let left = count;
        while (left > 9) {
            const name = order[all.length % order.length];
            all.push(name);
            left -= set[name].length;
        }
        const seek = (n, list) => {
            if (!n) return list;
            if (n < 0 || list.length > 5) return null;
            for (const name of CLOSE[kind][size]) {
                if (list.at(-1) === name && !TWICE.includes(name)) continue;
                const found = seek(n - set[name].length, [...list, name]);
                if (found) return found;
            }
            return null;
        };
        return all.concat(seek(left, []) || Array(Math.floor(left / 2)).fill('two').concat(left % 2 ? ['one'] : []));
    };

    /** The place of each still and of each name. */
    const plan = (chapters, wide) => {
        const slim = wide < 700, kind = slim ? 'slim' : 'wide', unit = wide / (slim ? 6 : 12), edge = n => Math.round(n * unit), items = [];
        let y = 0;
        const row = (chapter, own, each, films) => { // A name, and stills beside it
            const high = Math.round(each * unit * 9 / 16);
            items.push({ chapter, x: 0, y, w: edge(own), h: high });
            films.forEach((film, n) => items.push({ film, x: edge(own + each * n), y, w: edge(own + each * (n + 1)) - edge(own + each * n), h: high }));
            y += high;
        };
        chapters.forEach(chapter => {
            const films = chapter.films.slice(), size = chapter.size || 3, part = size > 1 ? 3 : 2;
            chapter.y = y;
            if (!films.length) return;
            if (chapter.name && wide < 960) { // Too narrow for a name inside a field
                items.push({ chapter, x: 0, y, w: wide, h: 92 });
                y += 92;
            } else if (chapter.name && size === 4 && films.length > 1) row(chapter, 4, 8, films.splice(0, 1));
            else if (chapter.name) {
                const each = films.length < 12 / part - 1 ? [0, 6, 4, 3, 2][films.length] : part, sum = Math.min(films.length, 12 / part - 1);
                row(chapter, 12 - each * sum, each, films.splice(0, sum));
            }
            bands(films.length, kind, size).forEach(name => {
                const band = BANDS[kind][name], down = n => y + Math.round(n * unit * 9 / 16);
                band.forEach(([x, top, w]) => items.push({ film: films.shift(), x: edge(x), y: down(top), w: edge(x + w) - edge(x), h: down(top + w) - down(top) }));
                y = down(Math.max(...band.map(([, top, w]) => top + w)));
            });
        });
        return { items, tall: y };
    };

    F.Wall = class {
        /**
         * @param {Element} box  Place. The tiles in it that the server printed leave.
         * @param {function(Object, Element, Object[])} open Gets the film of a tap, its tile, and all films of the wall.
         */
        constructor(page, box, open, context) {
            this.box = box;
            this.open = open;
            this.tiles = new Map();
            this.ribbon = new F.Ribbon(page, this);
            context.on(window, 'scroll', () => this.scrolled(), { passive: true });
            F.sized(box, () => { if (this.chapters && !F.isOpen() && box.clientWidth && box.clientWidth !== this.wide) this.turn(); }, context);
        }

        /** @param {Object[]} chapters Each has `films`, and it can have `name`, `score`, `size` (4 is the largest) and `ground`. */
        show(chapters, soft = false) {
            this.chapters = chapters;
            if (this.box.clientWidth) this.build(soft);
        }

        build(soft) {
            this.box.classList.add('is-built'); // At first, because it makes the room for the line at the side.
            this.wide = this.box.clientWidth;
            Object.assign(this, plan(this.chapters, this.wide));
            this.list = this.items.filter(item => item.film).map(item => item.film);
            const old = this.sheet, now = this.sheet = make('div', 'sheet');
            this.tiles = new Map();
            if (old && soft) {
                old.classList.add('is-out');
                this.box.append(now, old);
                window.setTimeout(() => old.remove(), 340);
            } else this.box.replaceChildren(now);
            this.box.style.height = this.tall + 'px';
            this.ribbon.paint();
            this.draw();
        }

        /** The page has another width, as after a turn of the phone: the film in the middle of the screen stays there, and the still with the focus keeps it. */
        turn() {
            const { items, middle, tall, kept } = this, inside = middle > 0 && middle < tall;
            const held = Array.from(this.tiles.keys()).find(n => this.tiles.get(n) === document.activeElement); // The order of the stills is the same at each width.
            const away = ({ film, y, h }) => film ? Math.abs(y + h / 2 - middle) - (film === kept ? 2 : 0) : Infinity; // Beside others in one row, the film of the last turn is the one.
            this.kept = inside ? items.reduce((best, item) => away(item) < away(best) ? item : best).film : null;
            this.later();
            this.build();
            const item = this.kept && this.items.find(({ film }) => film === this.kept);
            if (item) window.scrollTo({ top: window.scrollY + this.box.getBoundingClientRect().top + item.y + (item.h - window.innerHeight) / 2, behavior: 'instant' });
            if (held === undefined) return;
            this.draw();
            const still = this.tiles.get(held);
            if (still) still.focus({ preventScroll: true });
        }

        tile(item) {
            const { film } = item, box = F.link('', film.url, 'tile'), words = box.appendChild(make('span', 'tile-words'));
            box.setAttribute('aria-label', film.take ? film.film + ': ' + film.take : film.film);
            F.crumb(box, film);
            words.append(make('b', '', film.film), make('i', '', film.take));
            box.addEventListener('click', event => {
                if (event.metaKey || event.ctrlKey || event.shiftKey) return;
                event.preventDefault();
                this.open(film, box, this.list);
            });
            return box;
        }

        name(item) {
            const { chapter } = item, box = make('div', 'chapter' + (chapter.light ? ' is-light' : '') + (item.h < 120 ? ' is-small' : '')), head = box.appendChild(make('h2'));
            if (chapter.score) {
                box.style.setProperty('--star', Math.round(clamp(item.w / 9, 20, 34 + item.w * .02)) + 'px');
                head.append(F.stars(chapter.score));
            } else {
                box.style.setProperty('--size', Math.round(Math.min(item.w * .16, (item.h - 76) / 2)) + 'px');
                head.textContent = chapter.name;
            }
            box.append(make('p', '', F.films_say(chapter.films.length)));
            if (chapter.ground) box.style.background = chapter.ground;
            return box;
        }

        picture(box, { film, w }) {
            if (box.image) return;
            box.image = F.picture(film.still, w + 'px').then(image => {
                image.style.objectPosition = film.x * 100 + '% ' + film.y * 100 + '%';
                box.prepend(image);
                return F.glide(image, [{ opacity: .01 }, { opacity: 1 }], 380, 0, 'ease').then(() => F.release(image));
            }).catch(() => {});
        }

        draw() {
            if (!this.sheet || !this.box.offsetParent) return;
            const turns = this.box.clientWidth !== this.wide; // The wall is built again in a moment. Until then the browser can be at another place, so no still leaves.
            const top = -this.box.getBoundingClientRect().top, high = window.innerHeight, from = top - high * .8, to = top + high * 1.8, rushes = performance.now() < this.rush;
            let near = null, far = Infinity;
            if (!turns) this.middle = top + high / 2;
            this.items.forEach((item, n) => {
                let box = this.tiles.get(n);
                if (item.y >= to || item.y + item.h <= from) {
                    if (box && !turns) { box.remove(); this.tiles.delete(n); }
                    return;
                }
                if (!box) {
                    box = item.film ? this.tile(item) : this.name(item);
                    box.style.transform = 'translate(' + item.x + 'px,' + item.y + 'px)';
                    box.style.width = item.w + 'px';
                    box.style.height = item.h + 'px';
                    if (item.film) { box.classList.toggle('at-left', !item.x); box.classList.toggle('at-right', item.x + item.w > this.wide - 2); }
                    const after = Array.from(this.tiles.keys()).filter(k => k > n).sort((a, b) => a - b)[0]; // The keyboard goes through them in their order.
                    this.sheet.insertBefore(box, after === undefined ? null : this.tiles.get(after));
                    this.tiles.set(n, box);
                }
                if (item.film && !rushes) this.picture(box, item);
                if (F.touch.matches && item.film && item.w > this.wide * .6) { // A finger has no hover: the still in the middle says its name.
                    const away = Math.abs(item.y + item.h / 2 - top - high * .46);
                    if (away < far && away < item.h * .7) { far = away; near = box; }
                }
            });
            if (this.near !== near) {
                if (this.near) this.near.classList.remove('is-near');
                if (near) near.classList.add('is-near');
                this.near = near;
            }
            this.ribbon.follow(top, high);
        }

        /** While a reader goes over many films at once, the small stills are enough. */
        later() {
            this.rush = performance.now() + 140;
            window.clearTimeout(this.rushing);
            this.rushing = window.setTimeout(() => this.draw(), 170);
        }

        scrolled() {
            if (this.asked || !this.sheet) return;
            this.asked = true;
            window.requestAnimationFrame(() => {
                this.asked = false;
                if (Math.abs(window.scrollY - (this.before || 0)) > window.innerHeight * .8) this.later();
                this.before = window.scrollY;
                this.draw();
            });
        }

        /** How much of the screen the header of the site covers. */
        get head() { return parseFloat(window.getComputedStyle(this.box).scrollMarginTop) || 0; }

        to(chapter) {
            const y = window.scrollY + this.box.getBoundingClientRect().top + chapter.y - this.head;
            this.later();
            window.scrollTo({ top: y, behavior: F.quiet.matches || Math.abs(y - window.scrollY) > window.innerHeight * 4 ? 'instant' : 'smooth' });
        }
    };

    /* ---- The line at the side ---- */

    F.Ribbon = class {
        constructor(page, wall) {
            this.wall = wall;
            const box = this.box = page.appendChild(make('div', 'ribbon'));
            box.tabIndex = 0;
            Object.entries({ role: 'slider', 'aria-label': 'Move through the wall', 'aria-orientation': 'vertical', 'aria-valuemin': 0, 'aria-valuemax': 100, 'aria-valuenow': 0 }).forEach(([key, value]) => box.setAttribute(key, value));
            this.paper = box.appendChild(make('canvas'));
            this.paper.width = 1;
            this.paper.height = 600;
            this.here = box.appendChild(make('span', 'ribbon-here'));
            this.name = box.appendChild(make('span', 'ribbon-name'));
            const ride = event => { const area = box.getBoundingClientRect(); this.go((event.clientY - area.top) / area.height); };
            let held = false;
            box.addEventListener('pointerdown', event => {
                if (event.button) return;
                event.preventDefault();
                try { box.setPointerCapture(event.pointerId); } catch (error) { /* The finger is gone. */ }
                held = true;
                box.classList.add('is-held');
                ride(event);
            });
            box.addEventListener('pointermove', event => { if (held) ride(event); });
            ['pointerup', 'pointercancel', 'lostpointercapture'].forEach(kind => box.addEventListener(kind, () => { held = false; box.classList.remove('is-held'); }));
            F.hand(box);
            box.addEventListener('keydown', event => {
                const step = { ArrowDown: .01, ArrowUp: -.01, PageDown: .08, PageUp: -.08 }[event.key], ends = { Home: 0, End: 1 };
                if (step) this.go(this.place + step); else if (event.key in ends) this.go(ends[event.key]); else return;
                event.preventDefault();
            });
        }

        paint() {
            const { items, tall } = this.wall, high = this.paper.height, pen = this.paper.getContext('2d'), sums = Array.from({ length: high }, () => [0, 0, 0, 0]);
            items.forEach(({ film, y, w, h }) => {
                if (!film) return;
                const [L, a, b] = film.key || (film.key = F.lab(film.k)), weight = w * (.3 + Math.hypot(a, b) * 8), to = Math.min(high, Math.max(Math.floor(y / tall * high) + 1, Math.ceil((y + h) / tall * high)));
                for (let at = Math.floor(y / tall * high); at < to; at++) [L, a, b, 1].forEach((value, n) => { sums[at][n] += value * weight; });
            });
            let last = [.2, 0, 0];
            sums.forEach(([L, a, b, sum], y) => {
                if (sum) last = [L / sum, a / sum * 1.35, b / sum * 1.35];
                pen.fillStyle = F.css(last);
                pen.fillRect(0, y, 1, 1);
            });
        }

        /** @param {number} top How far the wall went over the upper edge of the screen. */
        follow(top, high) {
            const { tall, chapters, head } = this.wall, on = top > -high * .1 && top < tall - high * .4 && tall > high * 2.5;
            if (this.on !== on) { this.on = on; this.box.classList.toggle('is-on', on); }
            if (!on) return;
            const t = this.place = clamp((top + head) / Math.max(1, tall - high + head)), room = this.box.clientHeight, size = Math.max(8, high / tall * room);
            this.here.style.height = size + 'px';
            this.here.style.transform = 'translateY(' + t * (room - size) + 'px)';
            this.box.setAttribute('aria-valuenow', Math.round(t * 100));
            const chapter = chapters.filter(one => one.y <= top + high * (.1 + .88 * t)).pop() || chapters[0]; // The one at the top of the screen at the start, and at its lower edge at the end
            if (this.chapter !== chapter) {
                this.chapter = chapter;
                this.name.replaceChildren(chapter.score ? F.stars(chapter.score) : chapter.name || '');
                this.name.hidden = !chapter.name;
                this.box.setAttribute('aria-valuetext', chapter.say || chapter.name || '');
            }
            this.name.style.transform = 'translateY(' + clamp(t * room - 24, 0, room - 56) + 'px)';
        }

        go(t) {
            const { wall } = this;
            wall.later();
            window.scrollTo({ top: window.scrollY + wall.box.getBoundingClientRect().top - wall.head + clamp(t) * (wall.tall - window.innerHeight + wall.head), behavior: 'instant' });
        }
    };
})();
